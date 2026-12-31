<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\TechInvoice;
use App\Models\TechProject;
use App\Models\TechQuotation;
use App\Services\Payment\PaymentException;
use App\Services\Tech\ProjectService;

/**
 * Rinova Tech untuk klien (W6.2).
 *   GET  /dashboard/tech                      proyek + penawaran
 *   GET  /dashboard/tech/projects/{project}   progres, tahapan, kabar, invoice
 *   GET  /dashboard/tech/invoices/{invoice}   invoice (bisa dicetak)
 *   POST /dashboard/tech/invoices/{invoice}/pay   -> QRIS
 */
class TechController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index()
    {
        $user = auth()->user();
        $projects = TechProject::ownedBy($user->id)->latest('id')->get();
        $quotations = TechQuotation::query()
            ->where(fn($q) => $q->where('user_id', $user->id)->orWhere('client_email', strtolower((string) $user->email)))
            ->whereIn('status', ['sent', 'accepted', 'rejected'])
            ->latest('id')->limit(20)->get();

        return view('user.tech.index', compact('projects', 'quotations'));
    }

    public function project(TechProject $project)
    {
        $this->own($project->user_id);
        $project->load(['milestones', 'invoices', 'quotation']);
        $updates = $project->updates()->where('visible_to_client', true)->with('user:id,name')->limit(30)->get();

        return view('user.tech.project', compact('project', 'updates'));
    }

    public function invoice(TechInvoice $invoice)
    {
        $this->own($invoice->user_id);
        $invoice->load(['project.quotation', 'user']);

        return view('user.tech.invoice', ['invoice' => $invoice, 'payment' => $invoice->payments()->first()]);
    }

    public function pay(TechInvoice $invoice)
    {
        $this->own($invoice->user_id);

        try {
            $payment = $this->projects->startPayment($invoice);
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage() . ' Untuk sementara hubungi admin untuk pembayaran transfer.');
        }

        return redirect()->route('user.payments.show', $payment)->with('success', 'Scan QRIS untuk membayar invoice ' . $invoice->number . '.');
    }

    private function own(?int $userId): void
    {
        abort_if((int) $userId !== (int) auth()->id(), 404);
    }
}