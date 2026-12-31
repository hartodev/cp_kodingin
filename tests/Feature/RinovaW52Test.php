<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Payment;
use App\Models\PpobProduct;
use App\Models\PpobTransaction;
use App\Models\User;
use App\Services\Payment\MidtransClient;
use App\Services\Ppob\PpobException;
use App\Services\Ppob\PpobService;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W5.2 - pembelian PPOB: QRIS -> Digiflazz. Midtrans dan Digiflazz dipalsukan. */
class RinovaW52Test extends TestCase
{
    use DatabaseTransactions;

    private ?array $midtransStatus = null;

    /** Jawaban palsu Digiflazz /transaction (null = galat server). */
    private ?array $df = ['status' => 'Sukses', 'rc' => '00', 'message' => 'Transaksi Sukses', 'sn' => 'SN-123456', 'price' => 10100];

    private PpobProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key'      => 'SB-Mid-server-TESTW52',
            'services.midtrans.is_production'   => false,
            'services.midtrans.verify_status'   => true,
            'services.digiflazz.username'       => 'tesuser',
            'services.digiflazz.api_key'        => 'teskey',
            'services.digiflazz.webhook_secret' => 'rahasia',
            'services.digiflazz.testing'        => true,
        ]);
        Rinova::setLineEnabled('pay', true);

        $this->product = PpobProduct::create([
            'buyer_sku_code' => 'w52-' . Str::lower(Str::random(6)), 'type' => 'prepaid',
            'product_name' => 'Telkomsel 10.000 W52', 'category' => 'Pulsa', 'brand' => 'W52TSEL',
            'base_price' => 10100, 'sell_price' => 11000, 'is_active' => true,
        ])->fresh();

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            if (str_contains($url, 'midtrans.com')) {
                if (str_ends_with($url, '/v2/charge')) {
                    $order = $request->data()['transaction_details']['order_id'];

                    return Http::response(['status_code' => '201', 'transaction_id' => 'trx-' . $order, 'transaction_status' => 'pending',
                        'qr_string' => 'QR', 'actions' => [['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/' . $order . '/qr-code']]], 200);
                }
                if (str_ends_with($url, '/status')) {
                    return $this->midtransStatus === null
                        ? Http::response(['status_code' => '404'], 404)
                        : Http::response($this->midtransStatus + ['status_code' => '200', 'fraud_status' => 'accept'], 200);
                }

                return Http::response(['status_code' => '407'], 200);
            }
            if (str_ends_with($url, '/transaction')) {
                if ($this->df === null) {
                    return Http::response('gateway error', 502);
                }

                return Http::response(['data' => $this->df + [
                    'ref_id' => $request->data()['ref_id'], 'customer_no' => $request->data()['customer_no'],
                    'buyer_sku_code' => $request->data()['buyer_sku_code'],
                ]], 200);
            }

            return Http::response(['data' => ['rc' => '99']], 200);
        });
    }

    private function member(): User
    {
        return User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    }

    private function order(?User $user = null): PpobTransaction
    {
        [$tx] = app(PpobService::class)->order($user ?? $this->member(), $this->product, '0812-3456-7890');

        return $tx;
    }

    private function midtransNotify(Payment $payment, string $status): void
    {
        $this->midtransStatus = ['transaction_status' => $status, 'gross_amount' => $payment->total() . '.00'];
        $code = $status === 'settlement' ? '200' : '202';
        $gross = $payment->total() . '.00';
        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => $code, 'gross_amount' => $gross, 'transaction_status' => $status,
            'signature_key' => app(MidtransClient::class)->sign($payment->provider_order_id, $code, $gross),
        ])->assertOk();
    }

    private function payAndProcess(PpobTransaction $tx): PpobTransaction
    {
        $this->midtransNotify($tx->payments()->first(), 'settlement');
        $this->assertContains($tx->fresh()->status, ['paid', 'processing', 'success', 'failed']);

        return app(PpobService::class)->process($tx->id);
    }

    public function test_customer_number_normalization(): void
    {
        $this->assertSame('081234567890', PpobService::normalizeCustomer('+62 812-3456-7890', 'Pulsa'));
        $this->assertSame('081234567890', PpobService::normalizeCustomer('6281234567890', 'Data'));
        $this->assertSame('6281234567890', PpobService::normalizeCustomer('6281234567890', 'PLN'));
        $this->assertTrue(PpobService::validCustomer('12345678|1234'));
        $this->assertFalse(PpobService::validCustomer('12<script>'));
        $this->assertFalse(PpobService::validCustomer('123'));
    }

    public function test_order_requires_open_line_and_keys(): void
    {
        Rinova::setLineEnabled('pay', false);
        try {
            $this->order();
            $this->fail('lini tutup');
        } catch (PpobException $e) {
            $this->assertStringContainsString('belum dibuka', $e->getMessage());
        }

        Rinova::setLineEnabled('pay', true);
        config(['services.digiflazz.api_key' => '']);
        try {
            $this->order();
            $this->fail('kunci kosong');
        } catch (PpobException $e) {
            $this->assertStringContainsString('disiapkan', $e->getMessage());
        }

        config(['services.digiflazz.api_key' => 'teskey']);
        $this->product->update(['is_active' => false]);
        $this->expectException(PpobException::class);
        $this->order();
    }

    public function test_web_order_pay_and_success(): void
    {
        $user = $this->member();

        $this->actingAs($user)->get(route('user.pay.index', ['category' => 'Pulsa', 'brand' => 'W52TSEL']))
            ->assertOk()->assertSee('Telkomsel 10.000 W52')->assertSee('Rp 11.000');

        $res = $this->actingAs($user)->post(route('user.pay.store'), ['sku' => $this->product->buyer_sku_code, 'customer_no' => '+6281234567890']);
        $tx = PpobTransaction::where('user_id', $user->id)->latest('id')->first();
        $payment = $tx->payments()->first();
        $res->assertRedirect(route('user.payments.show', $payment));
        $this->assertSame('081234567890', $tx->customer_no);
        $this->assertSame(PpobTransaction::PENDING_PAYMENT, $tx->status);
        $this->assertSame('ppob', $payment->purpose);
        $this->assertSame('pay', $payment->line);
        $this->assertSame(11000, $payment->amount);

        // Pesan ulang produk + nomor sama: QR yang sama.
        $this->actingAs($user)->post(route('user.pay.store'), ['sku' => $this->product->buyer_sku_code, 'customer_no' => '081234567890']);
        $this->assertSame(1, PpobTransaction::where('user_id', $user->id)->count());

        $tx = $this->payAndProcess($tx);
        $this->assertSame(PpobTransaction::SUCCESS, $tx->status);
        $this->assertSame('SN-123456', $tx->sn);
        $this->assertSame(10100, $tx->provider_price);
        $this->assertTrue(Notification::where('user_id', $user->id)->where('title', 'Transaksi Berhasil')->exists());

        Http::assertSent(fn(HttpRequest $r) => str_ends_with($r->url(), '/transaction')
            && $r['ref_id'] === $tx->ref_id && $r['sign'] === md5('tesuser' . 'teskey' . $tx->ref_id)
            && $r['testing'] === true && $r['max_price'] === 11000 && $r['customer_no'] === '081234567890');

        $this->actingAs($user)->get(route('user.pay.show', $tx))->assertOk()->assertSee('SN-123456');
        $this->actingAs($this->member())->get(route('user.pay.show', $tx))->assertNotFound();

        // Diproses lagi: tidak ada perubahan, tidak dikirim ulang.
        $sentBefore = count(Http::recorded(fn(HttpRequest $r) => str_ends_with($r->url(), '/transaction')));
        app(PpobService::class)->process($tx->id);
        $this->assertSame($sentBefore, count(Http::recorded(fn(HttpRequest $r) => str_ends_with($r->url(), '/transaction'))));
    }

    public function test_pending_then_webhook_success(): void
    {
        $this->df = ['status' => 'Pending', 'rc' => '03', 'message' => 'Transaksi Pending', 'sn' => '', 'price' => 10100];
        $tx = $this->payAndProcess($this->order());
        $this->assertSame(PpobTransaction::PROCESSING, $tx->status);

        $body = json_encode(['data' => ['ref_id' => $tx->ref_id, 'status' => 'Sukses', 'rc' => '00', 'sn' => 'TOKEN-999', 'message' => 'Sukses', 'price' => 10100]]);

        $this->call('POST', route('api.v1.ppob.digiflazz.webhook'), [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE' => 'sha1=salah'], $body)->assertStatus(403);
        $this->assertSame(PpobTransaction::PROCESSING, $tx->fresh()->status);

        $this->call('POST', route('api.v1.ppob.digiflazz.webhook'), [], [], [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE' => 'sha1=' . hash_hmac('sha1', $body, 'rahasia')], $body)->assertOk();
        $tx->refresh();
        $this->assertSame(PpobTransaction::SUCCESS, $tx->status);
        $this->assertSame('TOKEN-999', $tx->sn);
    }

    public function test_failed_needs_refund_and_admin_marks_it(): void
    {
        $this->df = ['status' => 'Gagal', 'rc' => '44', 'message' => 'Nomor tidak valid', 'sn' => '', 'price' => 10100];
        $user = $this->member();
        $tx = $this->payAndProcess($this->order($user));

        $this->assertSame(PpobTransaction::FAILED, $tx->status);
        $this->assertSame('needed', $tx->refund_status);
        $this->assertSame('Gagal, dana akan dikembalikan', $tx->statusLabel());

        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $admin->syncRoles(['admin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin)->get(route('admin.ppob.transactions.index', ['refund' => 'needed']))->assertOk()->assertSee($tx->number);
        $this->actingAs($admin)->get(route('admin.ppob.transactions.show', $tx))->assertOk()->assertSee('Tandai sudah dikembalikan');
        $this->actingAs($admin)->post(route('admin.ppob.transactions.refund', $tx), [])->assertSessionHasErrors('refund_note');
        $this->actingAs($admin)->post(route('admin.ppob.transactions.refund', $tx), ['refund_note' => 'Transfer DANA 0812'])->assertSessionHas('success');

        $tx->refresh();
        $this->assertSame('done', $tx->refund_status);
        $this->assertSame($admin->id, $tx->refunded_by);
        $this->assertTrue(Notification::where('user_id', $user->id)->where('title', 'Dana Dikembalikan')->exists());
        $this->actingAs($admin)->post(route('admin.ppob.transactions.refund', $tx), ['refund_note' => 'lagi'])->assertSessionHas('error');
    }

    public function test_expired_payment_cancels_and_network_error_retries(): void
    {
        $tx = $this->order();
        $this->midtransNotify($tx->payments()->first(), 'expire');
        $this->assertSame(PpobTransaction::CANCELLED, $tx->fresh()->status);

        $this->df = null;
        $tx2 = $this->order();
        $tx2 = $this->payAndProcess($tx2);
        $this->assertSame(PpobTransaction::PROCESSING, $tx2->status);
        $this->assertStringContainsString('tidak normal', $tx2->message);

        $this->df = ['status' => 'Sukses', 'rc' => '00', 'message' => 'Sukses', 'sn' => 'SN-RETRY', 'price' => 10100];
        $tx2->forceFill(['last_checked_at' => now()->subMinutes(5)])->save();
        $this->artisan('rinova:ppob --process')->assertExitCode(0);
        $this->assertSame(PpobTransaction::SUCCESS, $tx2->fresh()->status);
    }

    public function test_api_catalog_order_and_show(): void
    {
        $this->getJson('/api/v1/ppob/catalog')->assertOk()->assertJsonPath('data.available', true);
        $this->getJson('/api/v1/ppob/products?category=Pulsa&brand=W52TSEL')->assertOk()
            ->assertJsonPath('data.0.sku', $this->product->buyer_sku_code)->assertJsonPath('data.0.price', 11000);

        $user = $this->member();
        Sanctum::actingAs($user);
        $id = $this->postJson('/api/v1/ppob/transactions', ['sku' => $this->product->buyer_sku_code, 'customer_no' => '081234567890'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.payment.status', 'pending')
            ->json('data.id');

        $this->getJson("/api/v1/ppob/transactions/{$id}")->assertOk()->assertJsonPath('data.customer_no', '081234567890');
        $this->getJson('/api/v1/ppob/transactions?status=waiting')->assertOk()->assertJsonPath('data.total', 1);
        $this->postJson('/api/v1/ppob/transactions', ['sku' => 'tidak-ada', 'customer_no' => '081234567890'])->assertNotFound();

        Sanctum::actingAs($this->member());
        $this->getJson("/api/v1/ppob/transactions/{$id}")->assertNotFound();

        Rinova::setLineEnabled('pay', false);
        $this->getJson('/api/v1/ppob/catalog')->assertNotFound();
    }
}