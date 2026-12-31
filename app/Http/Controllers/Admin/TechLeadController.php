<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TechLead;
use App\Models\User;
use App\Services\Tech\TechService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Rinova Tech (W6.1): lead konsultasi. Izin tech.kelola. */
class TechLeadController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'q'       => trim((string) $request->query('q', '')),
            'status'  => (string) $request->query('status', ''),
            'service' => (string) $request->query('service', ''),
        ];

        $leads = TechLead::query()->with('assignee:id,name')->withCount('quotations')
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn($w) => $w->where('number', 'like', $term)->orWhere('name', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('company', 'like', $term)->orWhere('whatsapp', 'like', $term));
            })
            ->when(array_key_exists($filters['status'], TechLead::STATUSES), fn($q) => $q->where('status', $filters['status']))
            ->when(array_key_exists($filters['service'], TechLead::SERVICES), fn($q) => $q->where('service', $filters['service']))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = TechLead::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.tech.leads.index', compact('leads', 'filters', 'counts'));
    }

    public function show(TechLead $lead)
    {
        $lead->load(['quotations', 'user', 'assignee']);
        $staff = User::query()->where('role', 'admin')->orderBy('name')->get(['id', 'name']);

        return view('admin.tech.leads.show', compact('lead', 'staff'));
    }

    public function update(Request $request, TechLead $lead)
    {
        $data = $request->validate([
            'status'      => ['required', Rule::in(array_keys(TechLead::STATUSES))],
            'admin_note'  => ['nullable', 'string', 'max:5000'],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'admin')],
        ]);

        $lead->update($data);

        return back()->with('success', 'Lead ' . $lead->number . ' disimpan.');
    }

    public function quote(Request $request, TechLead $lead, TechService $tech)
    {
        $quotation = $tech->draftFromLead($lead, $request->user());

        return redirect()->route('admin.tech.quotations.edit', $quotation)->with('success', 'Draft penawaran ' . $quotation->number . ' dibuat. Lengkapi item dan harga.');
    }
}