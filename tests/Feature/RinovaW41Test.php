<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\Payment\MidtransClient;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W4.1 - fondasi pembayaran QRIS Midtrans. Midtrans dipalsukan (Http::fake). */
class RinovaW41Test extends TestCase
{
    use DatabaseTransactions;

    private const KEY = 'SB-Mid-server-TESTKEY123';

    /** Jawaban palsu API status Midtrans: transaction_status, gross_amount (null = 404). */
    private ?array $statusReply = null;

    private int $chargeHttp = 201;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key'     => self::KEY,
            'services.midtrans.is_production'  => false,
            'services.midtrans.verify_status'  => true,
            'services.midtrans.expiry_minutes' => 30,
        ]);

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();

            if (str_ends_with($url, '/v2/charge')) {
                if ($this->chargeHttp !== 201) {
                    return Http::response(['status_code' => '400', 'status_message' => 'Uji gagal', 'validation_messages' => ['gross_amount salah']], 400);
                }
                $order = $request->data()['transaction_details']['order_id'];

                return Http::response([
                    'status_code'        => '201',
                    'status_message'     => 'QRIS transaction is created',
                    'transaction_id'     => 'trx-' . $order,
                    'order_id'           => $order,
                    'gross_amount'       => $request->data()['transaction_details']['gross_amount'] . '.00',
                    'payment_type'       => 'qris',
                    'transaction_status' => 'pending',
                    'actions'            => [['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/' . $order . '/qr-code']],
                    'qr_string'          => '00020101021226QRISUJI' . $order,
                    'expiry_time'        => now()->setTimezone('Asia/Jakarta')->addMinutes(30)->format('Y-m-d H:i:s'),
                ], 200);
            }

            if (str_ends_with($url, '/expire')) {
                return Http::response(['status_code' => '407', 'transaction_status' => 'expire'], 200);
            }

            if (str_ends_with($url, '/status')) {
                if ($this->statusReply === null) {
                    return Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."], 404);
                }
                preg_match('#/v2/([^/]+)/status$#', $url, $m);

                return Http::response($this->statusReply + [
                    'status_code'  => '200',
                    'order_id'     => rawurldecode($m[1] ?? ''),
                    'payment_type' => 'qris',
                    'fraud_status' => 'accept',
                ], 200);
            }

            return Http::response(['status_code' => '500'], 500);
        });
    }

    private function member(): User
    {
        return User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    }

    private function staff(?string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles($role ? [$role] : []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function service(): PaymentService
    {
        return app(PaymentService::class);
    }

    private function pay(?User $user = null, int $amount = 25000): Payment
    {
        return $this->service()->create([
            'user' => $user ?? $this->member(), 'line' => 'academy', 'purpose' => 'test',
            'amount' => $amount, 'description' => 'Uji W41',
        ]);
    }

    private function notify(Payment $payment, string $status, ?string $gross = null, ?string $signature = null)
    {
        $gross ??= $payment->total() . '.00';
        $code = $status === 'settlement' ? '200' : ($status === 'pending' ? '201' : '202');
        $sig = $signature ?? app(MidtransClient::class)->sign($payment->provider_order_id, $code, $gross);

        return $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => $code, 'gross_amount' => $gross,
            'transaction_status' => $status, 'signature_key' => $sig, 'transaction_id' => $payment->provider_ref,
        ]);
    }

    public function test_create_charges_qris_and_stores_qr(): void
    {
        $payment = $this->pay(null, 25000);

        $this->assertSame(Payment::PENDING, $payment->status);
        $this->assertMatchesRegularExpression('#^PAY/\d{8}/\d{5}$#', $payment->number);
        $this->assertMatchesRegularExpression('#^PAY-\d{8}-\d{5}-[A-Z0-9]{4}$#', $payment->provider_order_id);
        $this->assertStringContainsString('/qr-code', $payment->qr_url);
        $this->assertNotEmpty($payment->qr_string);
        $this->assertSame('trx-' . $payment->provider_order_id, $payment->provider_ref);
        $this->assertTrue($payment->expires_at->isFuture());
        $this->assertSame(1, PaymentEvent::where('payment_id', $payment->id)->where('type', 'created')->count());

        Http::assertSent(function (HttpRequest $r) use ($payment) {
            return $r->url() === 'https://api.sandbox.midtrans.com/v2/charge'
                && $r['payment_type'] === 'qris'
                && $r['transaction_details']['gross_amount'] === 25000
                && $r['transaction_details']['order_id'] === $payment->provider_order_id
                && $r['custom_expiry']['unit'] === 'minute'
                && $r->hasHeader('Authorization', 'Basic ' . base64_encode(self::KEY . ':'));
        });

        $events = PaymentEvent::where('payment_id', $payment->id)->get()->toJson();
        $this->assertStringNotContainsString(self::KEY, $events);
        $this->assertStringNotContainsString('QRISUJI', $events);
    }

    public function test_charge_failure_marks_failed(): void
    {
        $this->chargeHttp = 400;
        $before = Payment::count();

        try {
            $this->pay();
            $this->fail('harusnya PaymentException');
        } catch (PaymentException $e) {
            $this->assertStringContainsString('gross_amount salah', $e->getMessage());
            $this->assertStringNotContainsString(self::KEY, $e->getMessage());
        }

        $payment = Payment::latest('id')->first();
        $this->assertSame($before + 1, Payment::count());
        $this->assertSame(Payment::FAILED, $payment->status);
        $this->assertTrue(PaymentEvent::where('payment_id', $payment->id)->where('type', 'charge_failed')->exists());
    }

    public function test_unconfigured_or_invalid_amount_creates_nothing(): void
    {
        $before = Payment::count();

        try {
            $this->pay(null, 500);
            $this->fail('nominal kecil harus ditolak');
        } catch (PaymentException) {
        }

        config(['services.midtrans.server_key' => '']);
        try {
            $this->pay();
            $this->fail('tanpa kunci harus ditolak');
        } catch (PaymentException $e) {
            $this->assertStringContainsString('belum dikonfigurasi', $e->getMessage());
        }

        $this->assertSame($before, Payment::count());
        Http::assertNothingSent();
    }

    public function test_notification_rejects_bad_signature_and_ignores_unknown_order(): void
    {
        $payment = $this->pay();
        $this->statusReply = ['transaction_status' => 'settlement', 'gross_amount' => $payment->total() . '.00'];

        $this->notify($payment, 'settlement', null, str_repeat('a', 128))->assertStatus(403);
        $this->assertSame(Payment::PENDING, $payment->fresh()->status);

        $mid = app(MidtransClient::class);
        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => 'tidak-ada-123', 'status_code' => '200', 'gross_amount' => '1000.00',
            'transaction_status' => 'settlement', 'signature_key' => $mid->sign('tidak-ada-123', '200', '1000.00'),
        ])->assertOk()->assertJsonPath('message', 'Diabaikan.');
    }

    public function test_settlement_notification_is_verified_and_idempotent(): void
    {
        $payment = $this->pay();
        $this->statusReply = ['transaction_status' => 'settlement', 'gross_amount' => $payment->total() . '.00', 'settlement_time' => '2027-01-01 10:00:00'];

        $this->notify($payment, 'settlement')->assertOk()->assertJsonPath('message', 'OK');
        $this->notify($payment, 'settlement')->assertOk();

        $payment->refresh();
        $this->assertSame(Payment::PAID, $payment->status);
        $this->assertSame('2027-01-01 03:00:00', $payment->paid_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(1, $payment->meta['handled_paid']);
        $this->assertSame(1, PaymentEvent::where('payment_id', $payment->id)->where('type', 'notify')->count());
        $this->assertTrue(ActivityLog::where('action', 'payment.paid')->where('subject_id', $payment->id)->exists());

        Http::assertSent(fn(HttpRequest $r) => str_ends_with($r->url(), '/v2/' . $payment->provider_order_id . '/status'));
    }

    public function test_body_status_is_not_trusted(): void
    {
        $payment = $this->pay();
        // Body bilang settlement, tapi API status Midtrans masih pending.
        $this->statusReply = ['transaction_status' => 'pending', 'gross_amount' => $payment->total() . '.00'];

        $this->notify($payment, 'settlement')->assertOk();
        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_amount_mismatch_is_not_paid(): void
    {
        $payment = $this->pay(null, 25000);
        $this->statusReply = ['transaction_status' => 'settlement', 'gross_amount' => '1000.00'];

        $this->notify($payment, 'settlement')->assertOk()->assertJsonPath('message', 'Nominal tidak cocok, dicatat.');

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        $this->assertTrue(PaymentEvent::where('payment_id', $payment->id)->where('type', 'amount_mismatch')->exists());
    }

    public function test_expired_then_late_settlement_becomes_paid(): void
    {
        $payment = $this->pay();

        $this->statusReply = ['transaction_status' => 'expire', 'gross_amount' => $payment->total() . '.00'];
        $this->notify($payment, 'expire')->assertOk();
        $payment->refresh();
        $this->assertSame(Payment::EXPIRED, $payment->status);
        $this->assertSame(1, $payment->meta['handled_closed']);

        $this->statusReply = ['transaction_status' => 'settlement', 'gross_amount' => $payment->total() . '.00'];
        $this->notify($payment, 'settlement')->assertOk();
        $this->assertSame(Payment::PAID, $payment->fresh()->status);

        $this->assertFalse(PaymentService::allowed(Payment::PAID, Payment::EXPIRED));
        $this->assertTrue(PaymentService::allowed(Payment::PAID, Payment::REFUNDED));
    }

    public function test_refresh_expires_locally_after_deadline(): void
    {
        $payment = $this->pay();
        $payment->forceFill(['expires_at' => now()->subMinutes(5)])->save();
        $this->statusReply = ['transaction_status' => 'pending', 'gross_amount' => $payment->total() . '.00'];

        $after = $this->service()->refresh($payment, true);

        $this->assertSame(Payment::EXPIRED, $after->status);
        $this->assertTrue(PaymentEvent::where('payment_id', $payment->id)->where('type', 'expired_local')->exists());
        Http::assertSent(fn(HttpRequest $r) => str_ends_with($r->url(), '/v2/' . $payment->provider_order_id . '/expire'));
    }

    public function test_user_pages_only_for_owner(): void
    {
        $owner = $this->member();
        $other = $this->member();
        $payment = $this->pay($owner);
        $this->statusReply = ['transaction_status' => 'pending', 'gross_amount' => $payment->total() . '.00'];

        $this->actingAs($owner)->get(route('user.payments.show', $payment))
            ->assertOk()->assertSee($payment->number)->assertSee($payment->qr_url, false)->assertSee('QRIS Simulator');
        $this->actingAs($owner)->getJson(route('user.payments.status', $payment))
            ->assertOk()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.qr_string', null);
        $this->actingAs($owner)->get(route('user.payments.index'))->assertOk()->assertSee($payment->number);

        $this->actingAs($other)->get(route('user.payments.show', $payment))->assertNotFound();
        $this->actingAs($other)->getJson(route('user.payments.status', $payment))->assertNotFound();
    }

    public function test_api_lists_and_shows_own_payments(): void
    {
        $owner = $this->member();
        $payment = $this->pay($owner);
        $this->statusReply = ['transaction_status' => 'settlement', 'gross_amount' => $payment->total() . '.00'];

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/payments?status=pending')
            ->assertOk()->assertJsonPath('status', true)->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.number', $payment->number);

        $this->postJson("/api/v1/payments/{$payment->id}/check")
            ->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.is_paid', true);

        Sanctum::actingAs($this->member());
        $this->getJson("/api/v1/payments/{$payment->id}")->assertNotFound();
    }

    public function test_admin_access_and_test_payment(): void
    {
        $payment = $this->pay();

        $this->actingAs($this->staff('superadmin'))->get(route('admin.payments.index', ['q' => $payment->number]))
            ->assertOk()->assertSee($payment->number)->assertSee('Notification URL')->assertSee('Uji QRIS');
        $this->actingAs($this->staff('keuangan'))->get(route('admin.payments.show', $payment))
            ->assertOk()->assertSee($payment->provider_order_id);
        $this->actingAs($this->staff(null))->get(route('admin.payments.index'))->assertForbidden();

        // admin biasa: boleh lihat, tidak boleh membuat uji (keuangan.kelola).
        $admin = $this->staff('admin');
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk()->assertDontSee('Buat QR uji');
        $this->actingAs($admin)->post(route('admin.payments.test'), ['amount' => 10000, 'line' => 'academy'])->assertForbidden();

        $fin = $this->staff('keuangan');
        $res = $this->actingAs($fin)->post(route('admin.payments.test'), ['amount' => 10000, 'line' => 'pay']);
        $new = Payment::where('user_id', $fin->id)->latest('id')->first();
        $this->assertNotNull($new);
        $res->assertRedirect(route('admin.payments.show', $new));
        $this->assertSame('test', $new->purpose);
        $this->assertSame('pay', $new->line);

        $this->actingAs($fin)->get(route('admin.payments.show', $new))->assertOk()->assertSee($new->qr_url, false);

        $this->statusReply = ['transaction_status' => 'settlement', 'gross_amount' => '10000.00'];
        $this->actingAs($fin)->post(route('admin.payments.check', $new))->assertRedirect();
        $this->assertSame(Payment::PAID, $new->fresh()->status);

        config(['services.midtrans.is_production' => true]);
        $this->actingAs($fin)->post(route('admin.payments.test'), ['amount' => 10000, 'line' => 'pay'])
            ->assertSessionHas('error');
    }

    public function test_command_and_ping(): void
    {
        $this->artisan('rinova:payments')->expectsOutputToContain('Sandbox')->assertExitCode(0);
        $this->artisan('rinova:payments --ping')->expectsOutputToContain('kunci diterima')->assertExitCode(0);
    }
}