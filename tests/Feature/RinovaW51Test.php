<?php

namespace Tests\Feature;

use App\Models\PpobProduct;
use App\Models\User;
use App\Services\Ppob\DigiflazzClient;
use App\Services\Ppob\PpobCatalogSync;
use App\Services\Ppob\PpobException;
use App\Services\Ppob\PpobPricing;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W5.1 - katalog produk PPOB Digiflazz. Digiflazz dipalsukan (Http::fake). */
class RinovaW51Test extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, array<string, mixed>>|array<string, mixed> */
    private array $priceList = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.digiflazz.username'       => 'tesuser',
            'services.digiflazz.api_key'        => 'teskey',
            'services.digiflazz.webhook_secret' => 'rahasia',
            'services.digiflazz.testing'        => true,
            'services.digiflazz.base_url'       => 'https://api.digiflazz.com/v1',
        ]);

        PpobPricing::save(PpobPricing::DEFAULTS);

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            if (str_ends_with($url, '/cek-saldo')) {
                return Http::response(['data' => ['deposit' => 150000]], 200);
            }
            if (str_ends_with($url, '/price-list')) {
                return Http::response(['data' => $this->priceList], 200);
            }

            return Http::response(['data' => ['rc' => '99', 'message' => 'tidak dikenal']], 200);
        });
    }

    private function row(string $sku, int $price, string $category = 'Pulsa', string $brand = 'TELKOMSEL', array $extra = []): array
    {
        return $extra + [
            'product_name' => 'Produk ' . $sku, 'category' => $category, 'brand' => $brand, 'type' => 'Umum',
            'seller_name' => 'Seller Uji', 'price' => $price, 'buyer_sku_code' => $sku,
            'buyer_product_status' => true, 'seller_product_status' => true, 'unlimited_stock' => true,
            'stock' => 0, 'multi' => true, 'start_cut_off' => '23:45', 'end_cut_off' => '00:15', 'desc' => '-',
        ];
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    public function test_client_signs_requests_and_reads_balance(): void
    {
        $client = app(DigiflazzClient::class);

        $this->assertSame(150000, $client->balance());
        Http::assertSent(fn(HttpRequest $r) => str_ends_with($r->url(), '/cek-saldo')
            && $r['cmd'] === 'deposit' && $r['username'] === 'tesuser' && $r['sign'] === md5('tesuser' . 'teskey' . 'depo'));

        $this->priceList = ['rc' => '83', 'message' => 'Terlalu sering'];
        try {
            $client->priceList();
            $this->fail('harus galat');
        } catch (PpobException $e) {
            $this->assertSame('83', $e->rc);
            $this->assertStringContainsString('Terlalu sering', $e->getMessage());
            $this->assertStringNotContainsString('teskey', $e->getMessage());
        }

        $body = '{"data":{"ref_id":"X1","status":"Sukses"}}';
        $this->assertTrue($client->validWebhook($body, 'sha1=' . hash_hmac('sha1', $body, 'rahasia')));
        $this->assertFalse($client->validWebhook($body, 'sha1=salah'));

        config(['services.digiflazz.api_key' => '']);
        $this->assertFalse($client->configured());
    }

    public function test_sync_adds_updates_and_marks_missing(): void
    {
        $this->priceList = [$this->row('w51a', 5200), $this->row('w51b', 10100, 'Data', 'XL')];
        $sync = app(PpobCatalogSync::class);

        $s = $sync->run(true);
        $this->assertSame(2, $s['added']);
        Http::assertSent(fn(HttpRequest $r) => str_ends_with($r->url(), '/price-list') && $r['cmd'] === 'prepaid'
            && $r['sign'] === md5('tesuser' . 'teskey' . 'pricelist'));

        $a = PpobProduct::where('buyer_sku_code', 'w51a')->first();
        $this->assertSame(6200, $a->sell_price);
        $this->assertTrue($a->isSellable());

        // Admin mematikan produk A dan memberi margin khusus; sinkron berikutnya tidak menimpa.
        $a->forceFill(['is_active' => false, 'margin_type' => 'fixed', 'margin_value' => 300])->save();

        $this->priceList = [$this->row('w51a', 5300, extra: ['seller_product_status' => false])];
        $s = $sync->run(true);
        $this->assertGreaterThanOrEqual(1, $s['missing']);

        $a->refresh();
        $this->assertFalse($a->is_active);
        $this->assertSame(5600, $a->sell_price);
        $this->assertSame('Dinonaktifkan admin', $a->unavailableReason());
        $this->assertNotNull(PpobProduct::where('buyer_sku_code', 'w51b')->value('missing_at'));

        // Jeda minimum antar sinkron.
        $this->expectException(PpobException::class);
        $sync->run();
    }

    public function test_empty_price_list_does_not_wipe_catalog(): void
    {
        $this->priceList = [$this->row('w51c', 5000)];
        app(PpobCatalogSync::class)->run(true);

        $this->priceList = [];
        try {
            app(PpobCatalogSync::class)->run(true);
            $this->fail('harus galat');
        } catch (PpobException $e) {
            $this->assertStringContainsString('kosong', $e->getMessage());
        }

        $this->assertNull(PpobProduct::where('buyer_sku_code', 'w51c')->value('missing_at'));
    }

    public function test_pricing_rules(): void
    {
        $p = new PpobProduct(['category' => 'Games', 'base_price' => 9400]);

        PpobPricing::save(['default' => ['type' => 'fixed', 'value' => 1000], 'round' => 100,
            'categories' => ['Games' => ['type' => 'percent', 'value' => 500]]]);
        // 9400 + 5% (470) = 9870 -> dibulatkan ke 9900
        $this->assertSame(9900, PpobPricing::priceFor($p));

        $p->margin_type = 'fixed';
        $p->margin_value = 250;
        $this->assertSame(9700, PpobPricing::priceFor($p));
        $this->assertSame('produk', PpobPricing::ruleFor($p)['source']);

        $p->margin_type = null;
        $p->category = 'Pulsa';
        $this->assertSame(10400, PpobPricing::priceFor($p));
        $this->assertSame('umum', PpobPricing::ruleFor($p)['source']);
    }

    public function test_admin_pages_and_actions(): void
    {
        $this->priceList = [$this->row('w51d', 5000), $this->row('w51e', 20000, 'PLN', 'PLN')];
        $admin = $this->staff('admin');

        $this->actingAs($admin)->get(route('admin.ppob.products.index'))->assertOk()->assertSee('Sinkron sekarang')->assertSee('Rp 150.000');
        $this->actingAs($this->staff('keuangan'))->get(route('admin.ppob.products.index'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.ppob.products.sync'))->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.ppob.products.index', ['q' => 'w51d']))->assertOk()->assertSee('w51d')->assertDontSee('w51e');

        $d = PpobProduct::where('buyer_sku_code', 'w51d')->first();
        $this->actingAs($admin)->patch(route('admin.ppob.products.update', $d), ['margin_type' => 'percent', 'margin_value' => '2.5'])
            ->assertSessionHas('success');
        $d->refresh();
        $this->assertSame(250, $d->margin_value);
        $this->assertSame(5125, $d->sell_price);

        $this->actingAs($admin)->patch(route('admin.ppob.products.update', $d), ['is_active' => 0])->assertSessionHas('success');
        $this->assertFalse($d->fresh()->is_active);
        $this->assertSame(250, $d->fresh()->margin_value, 'sakelar tidak menghapus margin');

        $this->actingAs($admin)->post(route('admin.ppob.products.bulk'), ['action' => 'deactivate'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.ppob.products.bulk'), ['action' => 'deactivate', 'category' => 'PLN'])->assertSessionHas('success');
        $this->assertFalse(PpobProduct::where('buyer_sku_code', 'w51e')->value('is_active'));

        $this->actingAs($admin)->put(route('admin.ppob.margins'), [
            'default_type' => 'fixed', 'default_value' => 2000, 'round' => 0,
            'categories' => ['PLN' => ['type' => 'fixed', 'value' => 500], 'Pulsa' => ['type' => '', 'value' => '']],
        ])->assertSessionHas('success');
        $this->assertSame(20500, PpobProduct::where('buyer_sku_code', 'w51e')->value('sell_price'));
        $this->assertSame(['PLN' => ['type' => 'fixed', 'value' => 500]], PpobPricing::rules()['categories']);
    }

    public function test_command_runs(): void
    {
        $this->artisan('rinova:ppob --balance')->expectsOutputToContain('Rp 150.000')->assertExitCode(0);

        config(['services.digiflazz.username' => '']);
        $this->artisan('rinova:ppob')->expectsOutputToContain('KOSONG')->assertExitCode(0);
    }
}