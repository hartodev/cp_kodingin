<?php

namespace App\Services\Tech;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\TechInvoice;
use App\Models\TechMilestone;
use App\Models\TechProject;
use App\Models\TechQuotation;
use App\Models\User;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Rinova Tech (W6.2): proyek, milestone, progres, invoice.
 *
 *   createFromQuotation() : dipanggil saat penawaran disetujui -> proyek + invoice DP (atau penuh)
 *   markInvoicePaid()     : lunas lewat QRIS (handler) atau konfirmasi manual admin
 *   DP lunas -> proyek "Dikerjakan". Invoice pelunasan dibuat admin saat proyek siap diserahkan.
 */
class ProjectService
{
    public function __construct(private readonly PaymentService $payments) {}

    public function createFromQuotation(TechQuotation $quotation): TechProject
    {
        if ($existing = TechProject::where('tech_quotation_id', $quotation->id)->first()) {
            return $existing;
        }

        return DB::transaction(function () use ($quotation) {
            $quotation->loadMissing('items');
            $dp = (int) $quotation->dp_percent;

            $project = TechProject::create([
                'number'            => DocumentNumber::next('PRJ'),
                'tech_quotation_id' => $quotation->id,
                'user_id'           => $quotation->user_id,
                'manager_id'        => $quotation->created_by,
                'title'             => $quotation->title,
                'contract_value'    => (int) $quotation->total,
                'status'            => $dp > 0 ? 'waiting_dp' : 'in_progress',
                'start_date'        => $dp > 0 ? null : now()->toDateString(),
            ]);

            foreach ($quotation->items as $i => $item) {
                $project->milestones()->create(['title' => Str::limit($item->description, 191, ''), 'sort' => $i]);
            }
            $project->milestones()->create(['title' => 'Uji coba dan serah terima', 'sort' => $quotation->items->count()]);

            if ($dp >= 100) {
                $this->createInvoice($project, 'full', (int) $quotation->total, 'Pembayaran penuh ' . $project->title);
            } elseif ($dp > 0) {
                $this->createInvoice($project, 'dp', $quotation->dpAmount(), 'DP ' . $dp . '% ' . $project->title);
            }

            ActivityLog::record('tech.project', 'Proyek ' . $project->number . ' dari ' . $quotation->number, $project, ['value' => $project->contract_value]);

            return $project;
        });
    }

    public function createInvoice(TechProject $project, string $type, int $amount, ?string $title = null, ?string $dueDate = null): TechInvoice
    {
        if (! array_key_exists($type, TechInvoice::TYPES)) {
            throw new RuntimeException('Jenis invoice tidak dikenal.');
        }
        if ($amount < PaymentService::MIN_AMOUNT) {
            throw new RuntimeException('Nominal invoice minimal ' . Money::format(PaymentService::MIN_AMOUNT) . '.');
        }
        if (in_array($project->status, ['cancelled'], true)) {
            throw new RuntimeException('Proyek dibatalkan, tidak bisa membuat invoice.');
        }

        $invoice = $project->invoices()->create([
            'number'   => DocumentNumber::next('INV'),
            'user_id'  => $project->user_id,
            'type'     => $type,
            'title'    => Str::limit($title ?: TechInvoice::TYPES[$type] . ' ' . $project->title, 191, ''),
            'amount'   => $amount,
            'status'   => 'unpaid',
            'due_date' => $dueDate ?: now()->addDays(7)->toDateString(),
        ]);

        $this->notify($project, 'Invoice Baru', 'Invoice ' . $invoice->number . ' (' . Money::format($amount) . ') untuk ' . $project->title . ' sudah terbit.',
            '/dashboard/tech/invoices/' . $invoice->id);

        return $invoice;
    }

    /** Invoice pelunasan = nilai kontrak yang belum ditagih. */
    public function createFinalInvoice(TechProject $project): TechInvoice
    {
        $amount = $project->unbilled();
        if ($amount <= 0) {
            throw new RuntimeException('Semua nilai kontrak sudah ditagihkan.');
        }

        return $this->createInvoice($project, 'final', $amount, 'Pelunasan ' . $project->title);
    }

    /** QRIS untuk invoice: pakai yang masih aktif atau buat baru. */
    public function startPayment(TechInvoice $invoice): Payment
    {
        if ($invoice->status !== 'unpaid') {
            throw new PaymentException('Invoice ini tidak perlu dibayar.');
        }

        $active = $invoice->payments()
            ->where('status', Payment::PENDING)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
        if ($active) {
            return $active;
        }

        $invoice->loadMissing('user', 'project');

        return $this->payments->create([
            'user'           => $invoice->user,
            'line'           => 'tech',
            'purpose'        => 'tech_invoice',
            'amount'         => (int) $invoice->amount,
            'description'    => 'Invoice ' . $invoice->number,
            'payable'        => $invoice,
            'expiry_minutes' => 60,
            'items'          => [['invoice' => $invoice->number, 'project' => $invoice->project?->number]],
        ]);
    }

    /** Tandai lunas (dipanggil di dalam transaksi pembayaran atau oleh admin). Aman diulang. */
    public function markInvoicePaid(TechInvoice $invoice, string $via, ?User $admin = null, ?string $note = null): bool
    {
        if ($invoice->status === 'paid') {
            return false;
        }
        if (! in_array($invoice->status, ['unpaid', 'cancelled'], true)) {
            return false;
        }

        $invoice->forceFill([
            'status'       => 'paid',
            'paid_at'      => now(),
            'paid_via'     => $via,
            'paid_note'    => $note ? Str::limit($note, 255, '') : null,
            'confirmed_by' => $admin?->id,
        ])->save();

        $project = $invoice->project;
        if ($project && $project->status === 'waiting_dp' && in_array($invoice->type, ['dp', 'full'], true)) {
            $project->forceFill(['status' => 'in_progress', 'start_date' => $project->start_date ?? now()->toDateString()])->save();
        }

        if ($project) {
            $this->notify($project, 'Pembayaran Diterima', 'Invoice ' . $invoice->number . ' lunas. Terima kasih!'
                . ($invoice->type === 'dp' ? ' Proyek mulai dikerjakan.' : ''), '/dashboard/tech/projects/' . $project->id);
        }

        ActivityLog::record('tech.invoice.paid', 'Invoice ' . $invoice->number . ' lunas (' . $via . ')', $invoice, ['amount' => $invoice->amount, 'note' => $note], $admin);

        return true;
    }

    public function cancelInvoice(TechInvoice $invoice, User $admin): void
    {
        if ($invoice->status !== 'unpaid') {
            throw new RuntimeException('Hanya invoice yang belum dibayar yang bisa dibatalkan.');
        }

        $invoice->forceFill(['status' => 'cancelled'])->save();
        foreach ($invoice->payments()->where('status', Payment::PENDING)->get() as $payment) {
            $this->payments->cancel($payment, 'invoice dibatalkan');
        }

        ActivityLog::record('tech.invoice.cancelled', 'Invoice ' . $invoice->number . ' dibatalkan', $invoice, [], $admin);
    }

    public function updateProject(TechProject $project, array $data, User $admin): TechProject
    {
        $from = $project->status;
        $project->fill(collect($data)->only(['title', 'status', 'manager_id', 'start_date', 'due_date', 'notes'])->all());

        if ($project->status === 'completed' && $from !== 'completed') {
            $project->completed_at = now();
            $project->progress = 100;
            $this->notify($project, 'Proyek Selesai', 'Proyek ' . $project->title . ' sudah selesai. Terima kasih atas kepercayaannya!', '/dashboard/tech/projects/' . $project->id);
        } elseif ($project->status !== 'completed') {
            $project->completed_at = null;
        }

        if ($project->status === 'review' && $from !== 'review') {
            $this->notify($project, 'Siap Uji Coba', 'Proyek ' . $project->title . ' siap kamu uji coba.', '/dashboard/tech/projects/' . $project->id);
        }

        $project->save();
        $this->recalculate($project);

        ActivityLog::record('tech.project.update', 'Ubah proyek ' . $project->number . ' (' . $from . ' -> ' . $project->status . ')', $project, [], $admin);

        return $project->fresh();
    }

    public function addMilestone(TechProject $project, string $title, ?string $dueDate = null): TechMilestone
    {
        $milestone = $project->milestones()->create([
            'title'    => Str::limit(trim($title), 191, ''),
            'due_date' => $dueDate ?: null,
            'sort'     => (int) $project->milestones()->max('sort') + 1,
        ]);
        $this->recalculate($project);

        return $milestone;
    }

    public function setMilestoneStatus(TechMilestone $milestone, string $status): void
    {
        if (! array_key_exists($status, TechMilestone::STATUSES)) {
            throw new RuntimeException('Status tahapan tidak dikenal.');
        }

        $was = $milestone->status;
        $milestone->forceFill(['status' => $status, 'done_at' => $status === 'done' ? ($milestone->done_at ?? now()) : null])->save();
        $project = $milestone->project;
        $this->recalculate($project);

        if ($status === 'done' && $was !== 'done') {
            $this->notify($project, 'Tahapan Selesai', '"' . $milestone->title . '" selesai. Progres ' . $project->fresh()->progress . '%.', '/dashboard/tech/projects/' . $project->id);
        }
    }

    public function postUpdate(TechProject $project, User $author, string $body, bool $visible): void
    {
        $project->updates()->create(['user_id' => $author->id, 'body' => trim($body), 'visible_to_client' => $visible]);

        if ($visible) {
            $this->notify($project, 'Kabar Proyek', Str::limit($project->title . ': ' . trim($body), 200), '/dashboard/tech/projects/' . $project->id);
        }
    }

    /** Progres = tahapan selesai / semua tahapan. Proyek selesai = 100. */
    public function recalculate(TechProject $project): void
    {
        $total = $project->milestones()->count();
        $done = $project->milestones()->where('status', 'done')->count();
        $progress = $project->status === 'completed' ? 100 : ($total > 0 ? (int) floor($done / $total * 100) : 0);

        if ($progress !== (int) $project->progress) {
            $project->forceFill(['progress' => $progress])->save();
        }
    }

    private function notify(TechProject $project, string $title, string $message, string $url): void
    {
        if (! $project->user_id) {
            return;
        }

        Notification::create(['user_id' => $project->user_id, 'title' => $title, 'message' => $message, 'url' => $url]);
    }
}