<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Models\WalletMutation;
use App\Models\WalletTopup;
use App\Models\WalletWithdrawal;
use App\Services\Payment\MidtransClient;
use App\Services\Payment\WalletTopupPaymentHandler;
use App\Services\Wallet\WalletException;
use App\Services\Wallet\WalletService;
use App\Services\Wallet\WalletWithdrawalService;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W10.1 - Saldo: mutasi, isi saldo QRIS, penarikan, admin, API. */
class RinovaW101Test extends TestCase
{
    use DatabaseTransactions;

    private ?array $midtransStatus = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'SB-Mid-server-TESTW101', 'services.midtrans.is_production' => false, 'services.midtrans.verify_status' => true]);
        Rinova::setLineEnabled('pay', true);

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            if (str_ends_with($url, '/v2/charge')) {
                $order = $request->data()['transaction_details']['order_id'];

                return Http::response(['status_code' => '201', 'transaction_id' => 'trx-' . $order, 'transaction_status' => 'pending', 'qr_string' => 'QR',
                    'actions' => [['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/' . $order . '/qr-code']]], 200);
            }
            if (str_ends_with($url, '/status')) {
                return $this->midtransStatus === null
                    ? Http::response(['status_code' => '404'], 404)
                    : Http::response($this->midtransStatus + ['status_code' => '200', 'fraud_status' => 'accept'], 200);
            }

            return Http::response(['status_code' => '407'], 200);
        });
    }

    private function admin(string $role = 'superadmin'): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function member(): User
    {
        return User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    }

    private function settle(Payment $payment): void
    {
        $gross = $payment->total() . '.00';
        $this->midtransStatus = ['transaction_status' => 'settlement', 'gross_amount' => $gross];
        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => 'settlement',
            'signature_key' => app(MidtransClient::class)->sign($payment->provider_order_id, '200', $gross),
        ])->assertOk();
    }

    public function test_wallet_operations_and_idempotency(): void
    {
        $w = app(WalletService::class);
        $u = $this->member();

        $w->credit($u, 50000, 'adjust', 'awal', null, 'k1');
        $w->credit($u, 50000, 'adjust', 'awal lagi', null, 'k1'); // kunci sama: diabaikan
        $this->assertSame(50000, $w->wallet($u)->balance);

        $w->debit($u, 20000, 'ppob', 'beli');
        $w->hold($u, 10000, 'withdraw', 'tahan');
        $wallet = $w->wallet($u);
        $this->assertSame([30000, 10000, 20000], [$wallet->balance, $wallet->held, $wallet->available()]);

        try {
            $w->debit($u, 25000, 'ppob', 'terlalu besar');
            $this->fail('harusnya saldo tidak cukup');
        } catch (WalletException $e) {
            $this->assertStringContainsString('tidak cukup', $e->getMessage());
        }

        $w->commit($u, 10000, 'withdraw', 'keluar');
        $wallet = $w->wallet($u);
        $this->assertSame([20000, 0], [$wallet->balance, $wallet->held]);
        $this->assertSame(4, WalletMutation::where('user_id', $u->id)->count());
        $this->assertSame(20000, WalletMutation::where('user_id', $u->id)->latest('id')->first()->balance_after);

        // Dibekukan: tidak bisa belanja, tapi tetap bisa menerima
        $w->freeze($u, true, 'cek', $this->admin());
        $this->expectException(WalletException::class);
        $w->debit($u, 1000, 'ppob', 'beku');
    }

    public function test_topup_via_qris_credits_once(): void
    {
        $u = $this->member();
        $this->actingAs($u)->get(route('user.wallet.index'))->assertOk()->assertSee('Isi saldo');

        $res = $this->actingAs($u)->post(route('user.wallet.topup'), ['amount' => 50000]);
        $topup = WalletTopup::where('user_id', $u->id)->firstOrFail();
        $payment = $topup->payments()->firstOrFail();
        $res->assertRedirect(route('user.payments.show', $payment));
        $this->assertSame('wallet_topup', $payment->purpose);
        $this->assertSame(0, app(WalletService::class)->wallet($u)->balance);

        // Klik lagi dengan nominal sama: QR yang sama dipakai
        $this->actingAs($u)->post(route('user.wallet.topup'), ['amount' => 50000]);
        $this->assertSame(1, WalletTopup::where('user_id', $u->id)->count());

        $this->settle($payment);
        $this->settle($payment); // notifikasi ganda
        $this->assertSame('paid', $topup->fresh()->status);
        $this->assertSame(50000, app(WalletService::class)->wallet($u)->balance);
        $this->assertSame(1, WalletMutation::where('user_id', $u->id)->where('kind', 'topup')->count());
        $this->actingAs($u)->get(route('user.payments.show', $payment))->assertOk()->assertSee('Lihat saldo');

        // Refund QRIS setelah saldo terpakai: saldo boleh minus
        app(WalletService::class)->debit($u, 40000, 'ppob', 'terpakai');
        DB::transaction(function () use ($payment) {
            $payment->forceFill(['status' => Payment::REFUNDED])->save();
            app(WalletTopupPaymentHandler::class)->closed($payment);
        });
        $this->assertSame('refunded', $topup->fresh()->status);
        $this->assertSame(-40000, app(WalletService::class)->wallet($u)->balance);

        // Batas nominal
        $this->actingAs($u)->post(route('user.wallet.topup'), ['amount' => 5000])->assertSessionHas('error');
    }

    public function test_withdrawal_hold_paid_reject_cancel(): void
    {
        $u = $this->member();
        $svc = app(WalletWithdrawalService::class);
        app(WalletService::class)->credit($u, 200000, 'adjust', 'modal');
        $bank = ['bank_name' => 'BCA', 'bank_account_no' => '1234567890', 'bank_account_name' => 'Budi'];

        $this->actingAs($u)->post(route('user.wallet.withdraw'), ['amount' => 100000] + $bank)->assertSessionHas('success');
        $wd = WalletWithdrawal::where('user_id', $u->id)->firstOrFail();
        $wallet = app(WalletService::class)->wallet($u);
        $this->assertSame([200000, 100000], [$wallet->balance, $wallet->held]);

        // Hanya satu yang terbuka
        $this->actingAs($u)->post(route('user.wallet.withdraw'), ['amount' => 50000] + $bank)->assertSessionHas('error');

        $fin = $this->admin('keuangan');
        $this->actingAs($fin)->get(route('admin.wallet.withdrawals.index'))->assertOk()->assertSee($wd->number);
        $this->actingAs($fin)->post(route('admin.wallet.withdrawals.process', $wd), ['action' => 'paid', 'transfer_ref' => 'TRF-1'])->assertSessionHas('success');
        $wallet = app(WalletService::class)->wallet($u);
        $this->assertSame([100000, 0], [$wallet->balance, $wallet->held]);
        $this->assertSame('paid', $wd->fresh()->status);

        // Ditolak: saldo tersedia kembali
        $wd2 = $svc->request($u, 60000, $bank);
        $this->actingAs($fin)->post(route('admin.wallet.withdrawals.process', $wd2), ['action' => 'reject', 'admin_note' => 'rekening salah'])->assertSessionHas('success');
        $this->assertSame(100000, app(WalletService::class)->wallet($u)->available());

        // Dibatalkan member
        $wd3 = $svc->request($u, 50000, $bank);
        $this->actingAs($u)->post(route('user.wallet.withdrawals.cancel', $wd3))->assertSessionHas('success');
        $this->assertSame('cancelled', $wd3->fresh()->status);
        $this->assertSame(0, app(WalletService::class)->wallet($u)->held);

        // Member lain tidak bisa membatalkan
        $wd4 = $svc->request($u, 50000, $bank);
        $this->actingAs($this->member())->post(route('user.wallet.withdrawals.cancel', $wd4))->assertNotFound();
    }

    public function test_admin_pages_adjust_and_permissions(): void
    {
        $u = $this->member();
        $super = $this->admin();
        $this->actingAs($super)->get(route('admin.wallet.index'))->assertOk()->assertSee('Saldo Member');
        $this->actingAs($super)->post(route('admin.wallet.adjust', $u), ['direction' => 'credit', 'amount' => 25000, 'note' => 'bonus promo'])->assertSessionHas('success');
        $this->assertSame(25000, app(WalletService::class)->wallet($u)->balance);
        $this->actingAs($super)->get(route('admin.wallet.show', $u))->assertOk()->assertSee('bonus promo');
        $this->actingAs($super)->put(route('admin.wallet.settings'), ['topup_min' => 20000, 'topup_max' => 1000000, 'withdraw_min' => 50000, 'withdraw_enabled' => '1'])->assertSessionHas('success');
        $this->assertSame(20000, WalletService::topupMin());

        // Admin biasa mengikuti matriks izin: lihat boleh bila punya keuangan.lihat, ubah butuh keuangan.kelola.
        $admin = $this->admin('admin');
        $canSee = $admin->can('keuangan.lihat');
        $this->actingAs($admin)->get(route('admin.wallet.index'))->assertStatus($canSee ? 200 : 403);
        $this->actingAs($admin)->post(route('admin.wallet.adjust', $u), ['direction' => 'credit', 'amount' => 1000, 'note' => 'coba coba'])->assertForbidden();

        $this->assertNotSame(200, $this->actingAs($u)->get(route('admin.wallet.index'))->status());
    }

    public function test_api_wallet(): void
    {
        $u = $this->member();
        app(WalletService::class)->credit($u, 75000, 'adjust', 'awal');
        Sanctum::actingAs($u);

        $this->getJson('/api/v1/wallet')->assertOk()->assertJsonPath('data.available', 75000);
        $this->getJson('/api/v1/wallet/mutations')->assertOk()->assertJsonPath('data.items.0.amount', 75000);
        $this->postJson('/api/v1/wallet/topups', ['amount' => 30000])->assertOk()->assertJsonPath('data.topup.amount', 30000)->assertJsonStructure(['data' => ['payment' => ['id']]]);
        $res = $this->postJson('/api/v1/wallet/withdrawals', ['amount' => 60000, 'bank_name' => 'DANA', 'bank_account_no' => '081234567890', 'bank_account_name' => 'Budi'])->assertOk();
        $this->postJson('/api/v1/wallet/withdrawals/' . $res->json('data.id') . '/cancel')->assertOk()->assertJsonPath('data.status', 'cancelled');
    }
}