<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Payment;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use App\Support\PaymentPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pembayaran milik pengguna (wajib login).
 *
 *   GET  /api/v1/payments?status=all|pending|paid|closed&page=
 *   GET  /api/v1/payments/{payment}            (dipakai polling, cek ke Midtrans tiap 10 detik)
 *   POST /api/v1/payments/{payment}/check      (cek paksa, dibatasi throttle)
 *
 * Pembayaran milik pengguna lain dijawab 404.
 */
class PaymentController extends ApiController
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'status'   => ['nullable', Rule::in(['all', 'pending', 'paid', 'closed'])],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ], [
            'status.in' => 'Filter status tidak dikenal. Pilihan: all, pending, paid, closed.',
        ])->validate();

        $status = $params['status'] ?? 'all';

        $paginator = Payment::query()
            ->ownedBy($request->user()->id)
            ->when($status === 'pending', fn($q) => $q->where('status', Payment::PENDING))
            ->when($status === 'paid', fn($q) => $q->whereIn('status', [Payment::PAID, Payment::REFUNDED]))
            ->when($status === 'closed', fn($q) => $q->whereIn('status', [Payment::EXPIRED, Payment::FAILED, Payment::CANCELLED]))
            ->latest('id')
            ->paginate((int) ($params['per_page'] ?? 10))
            ->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn(Payment $p) => PaymentPresenter::make($p, false))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ]);
    }

    public function show(Request $request, int $payment): JsonResponse
    {
        $model = Payment::ownedBy($request->user()->id)->find($payment);

        if ($model === null) {
            return $this->fail('Pembayaran tidak ditemukan.', 404);
        }

        return $this->ok(PaymentPresenter::make($this->payments->poll($model)));
    }

    public function check(Request $request, int $payment): JsonResponse
    {
        $model = Payment::ownedBy($request->user()->id)->find($payment);

        if ($model === null) {
            return $this->fail('Pembayaran tidak ditemukan.', 404);
        }

        if ($model->isPending()) {
            try {
                $model = $this->payments->refresh($model);
            } catch (PaymentException $e) {
                return $this->fail($e->getMessage(), 503);
            }
        }

        return $this->ok(PaymentPresenter::make($model), $model->isPaid() ? 'Pembayaran sudah diterima.' : 'Status: ' . $model->statusLabel());
    }
}