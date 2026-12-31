<?php

namespace Tests\Feature;

use App\Models\MarketLedger;
use App\Models\MarketOrder;
use App\Models\MarketProduct;
use App\Models\MarketSeller;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\Market\MarketService;
use App\Services\Payment\MidtransClient;
use App\Support\AdminBadges;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W8.1 - Rinova Market: seller, review produk, beli QRIS, komisi, saldo. */
class RinovaW81Test extends TestCase
{
    use DatabaseTransactions;

    private ?array $midtransStatus = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        config(['services.midtrans.server_key' => 'SB-Mid-server-TESTW81', 'services.midtrans.is_production' => false, 'services.midtrans.verify_status' => true]);
        Rinova::setLineEnabled('market', true);
        Setting::set(MarketService::SETTING_COMMISSION, '10');
        Setting::set(MarketService::SETTING_HOLD_DAYS, '3');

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

    private function member(): User
    {
        return User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    }

    private function admin(string $role = 'admin'): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function applyData(): array
    {
        return ['store_name' => 'Toko W81', 'phone' => '081200000081', 'bank_name' => 'BCA', 'bank_account_no' => '123 456 789',
            'bank_account_name' => 'Seller W81', 'agree' => '1'];
    }

    /** @return array{0: MarketSeller, 1: User} */
    private function approvedSeller(): array
    {
        $user = $this->member();
        $seller = app(MarketService::class)->apply($user, $this->applyData());
        app(MarketService::class)->reviewSeller($seller, 'approve', $this->admin());

        return [$seller->fresh(), $user->fresh()];
    }

    private function listedProduct(MarketSeller $seller, int $price = 100000): MarketProduct
    {
        Storage::disk('local')->put('market/files/w81.zip', 'ISI-W81');

        return MarketProduct::create([
            'market_seller_id' => $seller->id, 'slug' => 'w81-' . uniqid(), 'title' => 'Aplikasi W81', 'category' => 'web_app',
            'file_path' => 'market/files/w81.zip', 'file_name' => 'aplikasi-w81.zip', 'file_size' => 7, 'price' => $price, 'status' => 'approved',
        ])->fresh();
    }

    private function settle(Payment $payment, string $status = 'settlement'): void
    {
        $gross = $payment->total() . '.00';
        $code = $status === 'settlement' ? '200' : '202';
        $this->midtransStatus = ['transaction_status' => $status, 'gross_amount' => $gross];
        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => $code, 'gross_amount' => $gross, 'transaction_status' => $status,
            'signature_key' => app(MidtransClient::class)->sign($payment->provider_order_id, $code, $gross),
        ])->assertOk();
    }

    public function test_seller_application_and_verification(): void
    {
        $user = $this->member();
        $this->actingAs($user)->get(route('user.market.seller'))->assertOk()->assertSee('Kirim pendaftaran');
        $this->actingAs($user)->post(route('user.market.seller.apply'), $this->applyData())->assertRedirect(route('user.market.seller'));

        $seller = MarketSeller::where('user_id', $user->id)->first();
        $this->assertSame('pending', $seller->status);
        $this->assertSame('123456789', $seller->bank_account_no);
        AdminBadges::flush();
        $this->assertGreaterThanOrEqual(1, AdminBadges::all()['market_sellers']);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.market.sellers.index', ['status' => 'pending']))->assertOk()->assertSee('Toko W81');
        $this->actingAs($admin)->post(route('admin.market.sellers.review', $seller), ['action' => 'reject'])->assertSessionHasErrors('admin_note');
        $this->actingAs($admin)->post(route('admin.market.sellers.review', $seller), ['action' => 'approve', 'commission_percent' => 5])->assertSessionHas('success');

        $seller->refresh();
        $this->assertSame('approved', $seller->status);
        $this->assertSame(5, MarketService::commissionPercent($seller));
        $this->assertTrue($user->fresh()->hasRole('seller'));
        $this->actingAs($user)->get(route('user.market.seller'))->assertOk()->assertSee('Produk baru');
        $this->actingAs($this->admin('keuangan'))->get(route('admin.market.sellers.index'))->assertForbidden();
    }

    public function test_product_review_flow(): void
    {
        [$seller, $user] = $this->approvedSeller();

        $this->actingAs($user)->post(route('user.market.seller.products.store'), [
            'title' => 'Kasir W81', 'category' => 'web_app', 'price' => 75000, 'submit' => '1',
        ])->assertSessionHas('error'); // belum ada file

        $this->actingAs($user)->post(route('user.market.seller.products.store'), [
            'title' => 'Kasir W81', 'category' => 'web_app', 'price' => 75000, 'submit' => '1',
            'file' => UploadedFile::fake()->create('kasir.zip', 50, 'application/zip'),
        ])->assertRedirect(route('user.market.seller'));
        $p = MarketProduct::where('market_seller_id', $seller->id)->where('title', 'Kasir W81')->first();
        $this->assertSame('review', $p->status);
        $this->get(route('market.show', $p))->assertNotFound();

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.market.products.index'))->assertOk()->assertSee('Kasir W81');
        $this->actingAs($admin)->get(route('admin.market.products.file', $p))->assertOk();
        $this->actingAs($admin)->post(route('admin.market.products.review', $p), ['decision' => 'reject'])->assertSessionHasErrors('review_note');
        $this->actingAs($admin)->post(route('admin.market.products.review', $p), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $p->fresh()->status);

        $this->get(route('market.index'))->assertOk()->assertSee('Kasir W81')->assertSee('Toko W81');
        $this->get(route('market.show', $p))->assertOk()->assertSee('Rp 75.000');

        // Diubah setelah tayang -> review ulang, tidak tayang.
        $this->actingAs($user)->put(route('user.market.seller.products.update', $p), [
            'title' => 'Kasir W81 Pro', 'category' => 'web_app', 'price' => 80000,
        ])->assertRedirect();
        $this->assertSame('review', $p->fresh()->status);
        $this->get(route('market.show', $p->fresh()))->assertNotFound();

        // Seller lain tidak bisa mengubah.
        [, $other] = $this->approvedSeller();
        $this->actingAs($other)->get(route('user.market.seller.products.edit', $p))->assertNotFound();
    }

    public function test_purchase_commission_balance_and_refund(): void
    {
        [$seller, $sellerUser] = $this->approvedSeller();
        $p = $this->listedProduct($seller, 100000);

        $this->actingAs($sellerUser)->post(route('user.market.buy', $p))->assertSessionHas('error'); // produk sendiri

        $buyer = $this->member();
        $res = $this->actingAs($buyer)->post(route('user.market.buy', $p));
        $order = MarketOrder::where('user_id', $buyer->id)->first();
        $payment = $order->payments()->first();
        $res->assertRedirect(route('user.payments.show', $payment));
        $this->assertSame('market', $payment->purpose);
        $this->assertSame(10000, $order->commission_amount);
        $this->assertSame(90000, $order->seller_amount);

        $this->actingAs($buyer)->get(route('user.market.download', $order))->assertNotFound();
        $this->settle($payment);
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame(1, $p->fresh()->sales_count);

        $seller->refresh();
        $this->assertSame(90000, $seller->balance());
        $this->assertSame(0, $seller->availableBalance(), 'masih masa tahan');
        MarketLedger::where('market_seller_id', $seller->id)->update(['available_at' => now()->subMinute()]);
        $this->assertSame(90000, $seller->availableBalance());

        $res = $this->actingAs($buyer)->get(route('user.market.download', $order));
        $res->assertOk();
        $this->assertSame('ISI-W81', $res->streamedContent());
        $this->actingAs($this->member())->get(route('user.market.download', $order))->assertNotFound();
        $this->actingAs($sellerUser)->get(route('user.market.seller'))->assertOk()->assertSee('Rp 90.000');

        // Notifikasi berulang tidak menggandakan saldo.
        $this->settle($payment);
        $this->assertSame(90000, $seller->fresh()->balance());

        $this->settle($payment->fresh(), 'refund');
        $this->assertSame('refunded', $order->fresh()->status);
        $this->assertSame(0, $seller->fresh()->balance());
    }

    public function test_suspended_seller_hides_products(): void
    {
        [$seller] = $this->approvedSeller();
        $p = $this->listedProduct($seller);
        $this->get(route('market.show', $p))->assertOk();

        app(MarketService::class)->reviewSeller($seller, 'suspend', $this->admin(), 'Laporan pelanggaran');
        $this->get(route('market.show', $p))->assertNotFound();
        $this->get(route('market.index'))->assertOk()->assertDontSee('Aplikasi W81');
    }

    public function test_api_market(): void
    {
        [$seller] = $this->approvedSeller();
        $p = $this->listedProduct($seller, 50000);

        $this->getJson('/api/v1/market/products')->assertOk()->assertJsonPath('data.data.0.slug', $p->slug);
        $this->getJson('/api/v1/market/products/' . $p->slug)->assertOk()->assertJsonPath('data.seller.name', 'Toko W81');

        $buyer = $this->member();
        Sanctum::actingAs($buyer);
        $res = $this->postJson('/api/v1/market/products/' . $p->slug . '/buy')->assertOk()->assertJsonPath('data.payment.status', 'pending');
        $order = MarketOrder::findOrFail($res->json('data.order.id'));
        $this->getJson("/api/v1/market/orders/{$order->id}/download-url")->assertNotFound();

        $this->settle($order->payments()->first());
        $this->getJson('/api/v1/market/purchases')->assertOk()->assertJsonPath('data.0.can_download', true);
        $url = $this->getJson("/api/v1/market/orders/{$order->id}/download-url")->assertOk()->json('data.url');

        auth()->forgetGuards();
        $this->get($url)->assertOk();
        $this->get(route('market.download.signed', ['order' => $order->id]))->assertForbidden();
    }
}