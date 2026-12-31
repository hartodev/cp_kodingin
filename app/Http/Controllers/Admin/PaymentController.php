<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use App\Support\PaymentPresenter;
use App\Support\Rinova;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Panel admin: daftar pembayaran semua lini (W4.1).
 *   lihat  : keuangan.lihat
 *   cek / buat uji (Sandbox) : keuangan.kelola
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request)
    {
        $filters = [
            'q'      => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'line'   => (string) $request->query('line', ''),
            'dari'   => (string) $request->query('dari', ''),
            'sampai' => (string) $request->query('sampai', ''),
        ];
        $tz = Rinova::timezone();

        $query = Payment::query()->with('user:id,name,email')
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn($w) => $w->where('number', 'like', $term)
                    ->orWhere('provider_order_id', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhereHas('user', fn($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->when(array_key_exists($filters['status'], Payment::STATUS_LABELS), fn($q) => $q->where('status', $filters['status']))
            ->when(in_array($filters['line'], PaymentService::LINES, true), fn($q) => $q->where('line', $filters['line']))
            ->when($this->date($filters['dari']), fn($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
            ->when($this->date($filters['sampai']), fn($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc()));

        $payments = (clone $query)->latest('id')->paginate(20)->withQueryString();

        $since = now()->subDays(30);
        $summary = [
            'paid_total' => (int) Payment::where('status', Payment::PAID)->where('paid_at', '>=', $since)->sum('amount'),
            'paid_count' => Payment::where('status', Payment::PAID)->where('paid_at', '>=', $since)->count(),
            'pending'    => Payment::pending()->count(),
            'failed'     => Payment::whereIn('status', [Payment::EXPIRED, Payment::FAILED, Payment::CANCELLED])->where('created_at', '>=', $since)->count(),
        ];

        $midtrans = $this->payments->client();
        $gateway = [
            'configured' => $midtrans->configured(),
            'mode'       => $midtrans->modeLabel(),
            'key_ok'     => $midtrans->keyMatchesMode(),
            'notify_url' => route('api.v1.payments.midtrans.notify'),
        ];

        return view('admin.payments.index', compact('payments', 'filters', 'summary', 'gateway'));
    }

    public function show(Payment $payment)
    {
        $payment->load(['user', 'events']);
        $canManage = auth()->user()->can('keuangan.kelola');

        return view('admin.payments.show', compact('payment', 'canManage'));
    }

    /** JSON polling untuk halaman detail (QR uji). */
    public function status(Payment $payment): JsonResponse
    {
        return response()->json(['status' => true, 'data' => PaymentPresenter::make($this->payments->poll($payment), false)]);
    }

    public function check(Payment $payment)
    {
        try {
            $after = $this->payments->refresh($payment, true);
        } catch (PaymentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Status dari Midtrans: ' . $after->statusLabel() . '.');
    }

    /** Buat tagihan uji coba (hanya mode Sandbox) untuk mencoba alur QRIS dari ujung ke ujung. */
    public function test(Request $request)
    {
        if ($this->payments->client()->isProduction()) {
            return back()->with('error', 'Pembayaran uji hanya tersedia di mode Sandbox.');
        }

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:' . PaymentService::MIN_AMOUNT, 'max:1000000'],
            'line'   => ['required', Rule::in(PaymentService::LINES)],
        ], [
            'amount.min' => 'Nominal minimal Rp ' . number_format(PaymentService::MIN_AMOUNT, 0, ',', '.') . '.',
        ]);

        try {
            $payment = $this->payments->create([
                'user'        => $request->user(),
                'line'        => $data['line'],
                'purpose'     => 'test',
                'amount'      => (int) $data['amount'],
                'description' => 'Uji QRIS Sandbox oleh ' . $request->user()->name,
                'expiry_minutes' => 15,
            ]);
        } catch (PaymentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.payments.show', $payment)
            ->with('success', 'Tagihan uji dibuat. Bayar lewat QRIS Simulator Midtrans.');
    }

    private function date(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}