<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TechInvoice;
use App\Models\TechMilestone;
use App\Models\TechProject;
use App\Models\User;
use App\Services\Tech\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Rinova Tech (W6.2): proyek, tahapan, kabar, invoice. Izin tech.kelola. */
class TechProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index(Request $request)
    {
        $filters = ['q' => trim((string) $request->query('q', '')), 'status' => (string) $request->query('status', '')];

        $projects = TechProject::query()->with(['user:id,name,email', 'manager:id,name'])
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn($w) => $w->where('number', 'like', $term)->orWhere('title', 'like', $term)
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->when(array_key_exists($filters['status'], TechProject::STATUSES), fn($q) => $q->where('status', $filters['status']))
            ->latest('id')->paginate(20)->withQueryString();

        $counts = TechProject::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $unpaid = (int) TechInvoice::where('status', 'unpaid')->sum('amount');

        return view('admin.tech.projects.index', compact('projects', 'filters', 'counts', 'unpaid'));
    }

    public function show(TechProject $project)
    {
        $project->load(['milestones', 'invoices.payments', 'quotation', 'user', 'manager']);
        $updates = $project->updates()->with('user:id,name')->limit(50)->get();
        $staff = User::query()->where('role', 'admin')->orderBy('name')->get(['id', 'name']);

        return view('admin.tech.projects.show', compact('project', 'updates', 'staff'));
    }

    public function update(Request $request, TechProject $project)
    {
        $data = $request->validate([
            'title'      => ['required', 'string', 'max:191'],
            'status'     => ['required', Rule::in(array_keys(TechProject::STATUSES))],
            'manager_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'admin')],
            'start_date' => ['nullable', 'date'],
            'due_date'   => ['nullable', 'date'],
            'notes'      => ['nullable', 'string', 'max:5000'],
        ]);

        $this->projects->updateProject($project, $data, $request->user());

        return back()->with('success', 'Proyek disimpan.');
    }

    public function addMilestone(Request $request, TechProject $project)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:191'], 'due_date' => ['nullable', 'date']]);
        $this->projects->addMilestone($project, $data['title'], $data['due_date'] ?? null);

        return back()->with('success', 'Tahapan ditambahkan.');
    }

    public function milestoneStatus(Request $request, TechMilestone $milestone)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(TechMilestone::STATUSES))]]);
        $this->projects->setMilestoneStatus($milestone, $data['status']);

        return back()->with('success', '"' . $milestone->title . '" sekarang ' . strtolower(TechMilestone::STATUSES[$data['status']]) . '.');
    }

    public function deleteMilestone(TechMilestone $milestone)
    {
        $project = $milestone->project;
        $milestone->delete();
        $this->projects->recalculate($project);

        return back()->with('success', 'Tahapan dihapus.');
    }

    public function postUpdate(Request $request, TechProject $project)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000'], 'visible_to_client' => ['nullable', 'boolean']]);
        $this->projects->postUpdate($project, $request->user(), $data['body'], $request->boolean('visible_to_client'));

        return back()->with('success', 'Kabar proyek disimpan.');
    }

    public function createInvoice(Request $request, TechProject $project)
    {
        $data = $request->validate([
            'type'     => ['required', Rule::in(array_keys(TechInvoice::TYPES))],
            'amount'   => ['nullable', 'integer', 'min:0'],
            'title'    => ['nullable', 'string', 'max:191'],
            'due_date' => ['nullable', 'date'],
        ]);

        try {
            $invoice = $data['type'] === 'final'
                ? $this->projects->createFinalInvoice($project)
                : $this->projects->createInvoice($project, $data['type'], (int) ($data['amount'] ?? 0), $data['title'] ?? null, $data['due_date'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Invoice ' . $invoice->number . ' dibuat. Klien diberi notifikasi.');
    }

    public function markPaid(Request $request, TechInvoice $invoice)
    {
        $data = $request->validate(['paid_note' => ['required', 'string', 'max:255']], [
            'paid_note.required' => 'Tulis bukti pembayaran (misalnya transfer BCA tgl ..., atas nama ...).',
        ]);

        if (! $this->projects->markInvoicePaid($invoice, 'manual', $request->user(), $data['paid_note'])) {
            return back()->with('error', 'Invoice ini sudah lunas atau tidak bisa ditandai lunas.');
        }

        return back()->with('success', 'Invoice ' . $invoice->number . ' ditandai lunas.');
    }

    public function cancelInvoice(Request $request, TechInvoice $invoice)
    {
        try {
            $this->projects->cancelInvoice($invoice, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Invoice ' . $invoice->number . ' dibatalkan.');
    }
}