<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\TechInvoice;
use App\Models\TechProject;
use App\Services\Payment\PaymentException;
use App\Services\Tech\ProjectService;
use App\Support\PaymentPresenter;
use App\Support\TechPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rinova Tech API untuk klien (W6.2, wajib login).
 *   GET  /api/v1/tech/projects
 *   GET  /api/v1/tech/projects/{id}
 *   POST /api/v1/tech/invoices/{id}/pay   -> data pembayaran QRIS
 */
class TechController extends ApiController
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index(Request $request): JsonResponse
    {
        $items = TechProject::ownedBy($request->user()->id)->latest('id')->get()
            ->map(fn(TechProject $p) => TechPresenter::project($p))->values();

        return $this->ok($items);
    }

    public function show(Request $request, int $project): JsonResponse
    {
        $model = TechProject::ownedBy($request->user()->id)->with(['milestones', 'invoices', 'quotation'])->find($project);
        if ($model === null) {
            return $this->fail('Proyek tidak ditemukan.', 404);
        }

        return $this->ok(TechPresenter::project($model, true));
    }

    public function pay(Request $request, int $invoice): JsonResponse
    {
        $model = TechInvoice::ownedBy($request->user()->id)->find($invoice);
        if ($model === null) {
            return $this->fail('Invoice tidak ditemukan.', 404);
        }

        try {
            $payment = $this->projects->startPayment($model);
        } catch (PaymentException $e) {
            return $this->fail($e->getMessage(), 422);
        }

        return $this->ok(['invoice' => TechPresenter::invoice($model->fresh()), 'payment' => PaymentPresenter::make($payment)], 'Silakan scan QRIS untuk membayar.');
    }
}