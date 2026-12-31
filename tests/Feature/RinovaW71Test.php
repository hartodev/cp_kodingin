<?php

namespace Tests\Feature;

use App\Models\DigitalOrder;
use App\Models\DigitalProduct;
use App\Models\Payment;
use App\Models\User;
use App\Services\Digital\DigitalService;
use App\Services\Payment\MidtransClient;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W7.1 - Rinova Digital: produk, beli QRIS / gratis, unduh privat. */
class RinovaW71Test extends TestCase
{
    use DatabaseTransactions;

    private ?array $midtransStatus = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        config(['services.midtrans.server_key' => 'SB-Mid-server-TESTW71', 'services.midtrans.is_production' => false, 'services.midtrans.verify_status' => true]);
        Rinova::setLineEnabled('digital', true);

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

    private function product(int $price = 49000, string $status = 'active'): DigitalProduct
    {
        Storage::disk('local')->put('digital/files/w71.zip', 'ISI-FILE-W71');

        return DigitalProduct::create([
            'slug' => 'w71-' . Str::lower(Str::random(8)), 'title' => 'Template W71', 'category' => 'template',
            'file_path' => 'digital/files/w71.zip', 'file_name' => 'template-w71.zip', 'file_size' => 12,
            'price' => $price, 'status' => $status,
        ])->fresh();
    }

    public function test_admin_creates_product_with_private_file(): void
    {
        $admin = $this->admin('admin');
        $this->actingAs($admin)->get(route('admin.digital.products.index'))->assertOk()->assertSee('Produk baru');
        $this->actingAs($this->admin('keuangan'))->get(route('admin.digital.products.index'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.digital.products.store'), [
            'title' => 'Ebook Laravel W71', 'category' => 'ebook', 'price' => 0, 'status' => 'active',
        ])->assertSessionHas('error'); // aktif tanpa file

        $this->actingAs($admin)->post(route('admin.digital.products.store'), [
            'title' => 'Ebook Laravel W71', 'category' => 'ebook', 'price' => 500, 'status' => 'draft',
        ])->assertSessionHas('error'); // harga di bawah minimum

        $res = $this->actingAs($admin)->post(route('admin.digital.products.store'), [
            'title' => 'Ebook Laravel W71', 'category' => 'ebook', 'price' => 25000, 'status' => 'active', 'summary' => 'Belajar Laravel',
            'cover' => UploadedFile::fake()->image('cover.jpg'),
            'file' => UploadedFile::fake()->create('ebook-laravel.pdf', 300, 'application/pdf'),
        ]);
        $p = DigitalProduct::where('title', 'Ebook Laravel W71')->latest('id')->first();
        $res->assertRedirect(route('admin.digital.products.edit', $p));
        $this->assertSame('ebook-laravel.pdf', $p->file_name);
        Storage::disk('local')->assertExists($p->file_path);
        Storage::disk('public')->assertExists($p->cover);
        $this->assertStringStartsWith('digital/files/', $p->file_path);
    }

    public function test_public_catalog_and_line_toggle(): void
    {
        $p = $this->product();
        $this->get(route('digital.index'))->assertOk()->assertSee('Template W71')->assertSee('Rp 49.000');
        $this->get(route('digital.show', $p))->assertOk()->assertSee('Masuk untuk membeli')->assertSee('template-w71.zip');

        $draft = $this->product(10000, 'draft');
        $this->get(route('digital.show', $draft))->assertNotFound();

        Rinova::setLineEnabled('digital', false);
        $this->get(route('digital.index'))->assertNotFound();
    }

    public function test_free_product_is_owned_instantly_and_downloadable(): void
    {
        $user = $this->member();
        $p = $this->product(0);

        $this->actingAs($user)->post(route('user.digital.buy', $p))->assertRedirect(route('user.digital.index'));
        $order = DigitalOrder::where('user_id', $user->id)->first();
        $this->assertSame('paid', $order->status);
        $this->assertSame(1, $p->fresh()->sales_count);

        $res = $this->actingAs($user)->get(route('user.digital.download', $order));
        $res->assertOk();
        $this->assertSame('ISI-FILE-W71', $res->streamedContent());
        $this->assertSame(1, $order->fresh()->downloads);

        // Ambil lagi: tidak membuat order kedua.
        $this->actingAs($user)->post(route('user.digital.buy', $p));
        $this->assertSame(1, DigitalOrder::where('user_id', $user->id)->count());

        $this->actingAs($this->member())->get(route('user.digital.download', $order))->assertNotFound();
    }

    public function test_paid_product_via_qris(): void
    {
        $user = $this->member();
        $p = $this->product(49000);

        $res = $this->actingAs($user)->post(route('user.digital.buy', $p));
        $order = DigitalOrder::where('user_id', $user->id)->first();
        $payment = $order->payments()->first();
        $res->assertRedirect(route('user.payments.show', $payment));
        $this->assertSame('pending', $order->status);
        $this->assertSame('digital', $payment->purpose);
        $this->assertSame(49000, $payment->amount);

        $this->actingAs($user)->get(route('user.digital.download', $order))->assertNotFound();

        $gross = $payment->total() . '.00';
        $this->midtransStatus = ['transaction_status' => 'settlement', 'gross_amount' => $gross];
        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => 'settlement',
            'signature_key' => app(MidtransClient::class)->sign($payment->provider_order_id, '200', $gross),
        ])->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->actingAs($user)->get(route('user.digital.download', $order))->assertOk();
        $this->actingAs($user)->get(route('digital.show', $p))->assertOk()->assertSee('Kamu sudah memiliki produk ini');
        $this->actingAs($user)->get(route('user.payments.show', $payment))->assertOk()->assertSee('Unduh produk');
    }

    public function test_expired_payment_cancels_order(): void
    {
        $user = $this->member();
        [$order, $payment] = app(DigitalService::class)->buy($user, $this->product(30000));

        $gross = $payment->total() . '.00';
        $this->midtransStatus = ['transaction_status' => 'expire', 'gross_amount' => $gross];
        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => '202', 'gross_amount' => $gross, 'transaction_status' => 'expire',
            'signature_key' => app(MidtransClient::class)->sign($payment->provider_order_id, '202', $gross),
        ])->assertOk();

        $this->assertSame(Payment::EXPIRED, $payment->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_api_buy_library_and_signed_download(): void
    {
        $user = $this->member();
        $p = $this->product(0);

        $this->getJson('/api/v1/digital/products')->assertOk()->assertJsonPath('data.data.0.slug', $p->slug);
        $this->getJson('/api/v1/digital/products/' . $p->slug)->assertOk()->assertJsonPath('data.price_label', 'GRATIS');

        Sanctum::actingAs($user);
        $orderId = $this->postJson('/api/v1/digital/products/' . $p->slug . '/buy')->assertOk()
            ->assertJsonPath('data.order.status', 'paid')->assertJsonPath('data.payment', null)->json('data.order.id');
        $this->getJson('/api/v1/digital/library')->assertOk()->assertJsonPath('data.0.can_download', true);

        $url = $this->getJson("/api/v1/digital/orders/{$orderId}/download-url")->assertOk()->json('data.url');
        $this->assertStringContainsString('signature=', $url);

        auth()->forgetGuards();
        $this->get($url)->assertOk();
        $this->get(route('digital.download.signed', ['order' => $orderId]))->assertForbidden();

        Sanctum::actingAs($this->member());
        $this->getJson("/api/v1/digital/orders/{$orderId}/download-url")->assertNotFound();
    }
}