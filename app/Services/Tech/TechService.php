<?php

namespace App\Services\Tech;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\TechLead;
use App\Models\TechQuotation;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Rinova Tech (W6.1): lead konsultasi dan penawaran.
 * Semua hitungan nominal di sini (rupiah bulat), bukan di form.
 */
class TechService
{
    public const DEFAULT_TERMS = "1. Pembayaran DP sesuai persentase di atas sebelum pengerjaan dimulai.\n"
        . "2. Pelunasan dibayar setelah aplikasi selesai dan diserahkan.\n"
        . "3. Revisi minor gratis selama masa uji coba 14 hari.\n"
        . "4. Penambahan fitur di luar daftar di atas dihitung terpisah.";

    public function createLead(array $data, ?User $user = null, ?string $ip = null): TechLead
    {
        $lead = TechLead::create([
            'number'      => DocumentNumber::next('LEAD'),
            'user_id'     => $user?->id,
            'name'        => Str::limit(trim($data['name']), 120, ''),
            'email'       => Str::lower(trim($data['email'])),
            'whatsapp'    => isset($data['whatsapp']) ? Str::limit(trim((string) $data['whatsapp']), 30, '') : null,
            'company'     => isset($data['company']) ? Str::limit(trim((string) $data['company']), 120, '') : null,
            'service'     => $data['service'],
            'budget'      => $data['budget'] ?? null,
            'timeline'    => $data['timeline'] ?? null,
            'description' => trim($data['description']),
            'status'      => 'new',
            'ip'          => $ip,
        ]);

        ActivityLog::record('tech.lead', 'Konsultasi baru ' . $lead->number . ' dari ' . $lead->name, $lead, ['service' => $lead->service], $user);

        return $lead;
    }

    /** Draft penawaran baru dari lead (judul dan data klien diisi otomatis). */
    public function draftFromLead(TechLead $lead, User $admin): TechQuotation
    {
        return $this->saveQuotation(new TechQuotation(), [
            'title'          => 'Pembuatan ' . $lead->serviceLabel() . ($lead->company ? ' - ' . $lead->company : ''),
            'client_name'    => $lead->name,
            'client_email'   => $lead->email,
            'client_company' => $lead->company,
            'valid_until'    => now()->addDays(14)->toDateString(),
            'dp_percent'     => 50,
            'discount'       => 0,
            'tax_percent'    => 0,
            'terms'          => self::DEFAULT_TERMS,
            'items'          => [['description' => $lead->serviceLabel(), 'qty' => 1, 'unit' => 'paket', 'unit_price' => 0]],
        ], $admin, $lead);
    }

    /**
     * Simpan penawaran + item, hitung ulang total.
     *
     * @param array{title:string, client_name:string, client_email:string, client_company?:?string,
     *              valid_until?:?string, dp_percent:int, discount:int, tax_percent:int,
     *              notes?:?string, terms?:?string, items: array<int, array{description:string, qty:int, unit?:?string, unit_price:int}>} $data
     */
    public function saveQuotation(TechQuotation $quotation, array $data, User $admin, ?TechLead $lead = null): TechQuotation
    {
        if ($quotation->exists && ! $quotation->isEditable()) {
            throw new RuntimeException('Penawaran yang sudah disetujui / ditolak tidak bisa diubah.');
        }

        return DB::transaction(function () use ($quotation, $data, $admin, $lead) {
            $items = collect($data['items'] ?? [])
                ->filter(fn($i) => trim((string) ($i['description'] ?? '')) !== '')
                ->values()
                ->map(fn($i, $n) => [
                    'description' => Str::limit(trim((string) $i['description']), 255, ''),
                    'qty'         => max(1, (int) ($i['qty'] ?? 1)),
                    'unit'        => ($u = trim((string) ($i['unit'] ?? ''))) !== '' ? Str::limit($u, 30, '') : null,
                    'unit_price'  => max(0, (int) ($i['unit_price'] ?? 0)),
                    'sort'        => $n,
                ])
                ->map(fn($i) => $i + ['amount' => $i['qty'] * $i['unit_price']]);

            $subtotal = (int) $items->sum('amount');
            $discount = min(max(0, (int) ($data['discount'] ?? 0)), $subtotal);
            $taxPercent = min(max(0, (int) ($data['tax_percent'] ?? 0)), 100);
            $tax = (int) round(($subtotal - $discount) * $taxPercent / 100);

            if (! $quotation->exists) {
                $quotation->forceFill([
                    'number'       => DocumentNumber::next('QUO'),
                    'public_token' => Str::random(48),
                    'tech_lead_id' => $lead?->id,
                    'status'       => 'draft',
                    'created_by'   => $admin->id,
                ]);
            }

            $quotation->forceFill([
                'title'          => Str::limit(trim($data['title']), 191, ''),
                'client_name'    => Str::limit(trim($data['client_name']), 120, ''),
                'client_email'   => Str::lower(trim($data['client_email'])),
                'client_company' => ($c = trim((string) ($data['client_company'] ?? ''))) !== '' ? Str::limit($c, 120, '') : null,
                'valid_until'    => $data['valid_until'] ?: null,
                'dp_percent'     => min(max(0, (int) ($data['dp_percent'] ?? 50)), 100),
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'tax_percent'    => $taxPercent,
                'tax'            => $tax,
                'total'          => $subtotal - $discount + $tax,
                'notes'          => ($n = trim((string) ($data['notes'] ?? ''))) !== '' ? $n : null,
                'terms'          => ($t = trim((string) ($data['terms'] ?? ''))) !== '' ? $t : null,
            ])->save();

            $quotation->items()->delete();
            foreach ($items as $item) {
                $quotation->items()->create($item);
            }

            if ($lead && in_array($lead->status, ['new', 'contacted'], true)) {
                $lead->update(['status' => 'quoted']);
            }

            ActivityLog::record('tech.quotation', 'Simpan penawaran ' . $quotation->number, $quotation, ['total' => $quotation->total], $admin);

            return $quotation->fresh('items');
        });
    }

    public function send(TechQuotation $quotation, User $admin): TechQuotation
    {
        if (! $quotation->isEditable()) {
            throw new RuntimeException('Penawaran ini sudah selesai.');
        }
        if ($quotation->total <= 0 || $quotation->items()->count() === 0) {
            throw new RuntimeException('Isi item dan harga dulu sebelum mengirim penawaran.');
        }

        $quotation->forceFill(['status' => 'sent', 'sent_at' => $quotation->sent_at ?? now()])->save();

        if ($quotation->user_id === null) {
            $owner = User::where('email', $quotation->client_email)->first();
            if ($owner) {
                Notification::create([
                    'user_id' => $owner->id,
                    'title'   => 'Penawaran Baru',
                    'message' => 'Penawaran ' . $quotation->number . ' "' . $quotation->title . '" sudah tersedia.',
                    'url'     => '/tech/quotation/' . $quotation->public_token,
                ]);
            }
        }

        ActivityLog::record('tech.quotation.sent', 'Kirim penawaran ' . $quotation->number, $quotation, [], $admin);

        return $quotation;
    }

    /** Klien menyetujui. Wajib login dengan email yang sama seperti di penawaran. */
    public function accept(TechQuotation $quotation, User $user, ?string $note = null): TechQuotation
    {
        $this->guardResponder($quotation, $user);

        DB::transaction(function () use ($quotation, $user, $note) {
            $quotation->forceFill([
                'status'        => 'accepted',
                'user_id'       => $user->id,
                'responded_at'  => now(),
                'response_note' => $note ? Str::limit(trim($note), 255, '') : null,
            ])->save();

            if ($quotation->lead) {
                $quotation->lead->update(['status' => 'won', 'user_id' => $quotation->lead->user_id ?? $user->id]);
            }

            if (method_exists($user, 'assignRole') && ! $user->hasRole('klien')) {
                try {
                    $user->assignRole('klien');
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });

        ActivityLog::record('tech.quotation.accepted', 'Penawaran ' . $quotation->number . ' disetujui', $quotation, ['total' => $quotation->total], $user);

        // W6.2: penawaran disetujui -> proyek + invoice DP.
        app(ProjectService::class)->createFromQuotation($quotation->fresh());

        return $quotation->fresh();
    }

    public function reject(TechQuotation $quotation, User $user, ?string $note = null): TechQuotation
    {
        $this->guardResponder($quotation, $user);

        $quotation->forceFill([
            'status'        => 'rejected',
            'user_id'       => $user->id,
            'responded_at'  => now(),
            'response_note' => $note ? Str::limit(trim($note), 255, '') : null,
        ])->save();

        if ($quotation->lead && ! $quotation->lead->quotations()->whereIn('status', ['draft', 'sent', 'accepted'])->exists()) {
            $quotation->lead->update(['status' => 'lost']);
        }

        ActivityLog::record('tech.quotation.rejected', 'Penawaran ' . $quotation->number . ' ditolak', $quotation, ['note' => $note], $user);

        return $quotation->fresh();
    }

    public function emailMatches(TechQuotation $quotation, User $user): bool
    {
        return Str::lower(trim((string) $user->email)) === Str::lower(trim((string) $quotation->client_email));
    }

    private function guardResponder(TechQuotation $quotation, User $user): void
    {
        if (! $quotation->canRespond()) {
            throw new RuntimeException($quotation->effectiveStatus() === 'expired'
                ? 'Masa berlaku penawaran sudah habis. Hubungi kami untuk penawaran baru.'
                : 'Penawaran ini sudah tidak bisa diubah.');
        }

        if ($user->role !== 'user') {
            throw new RuntimeException('Gunakan akun klien (bukan akun staf) untuk menanggapi penawaran.');
        }

        if (! $this->emailMatches($quotation, $user)) {
            throw new RuntimeException('Masuk dengan email ' . $quotation->client_email . ' untuk menanggapi penawaran ini.');
        }
    }
}