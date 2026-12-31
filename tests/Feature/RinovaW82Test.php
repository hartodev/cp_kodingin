<?php

namespace Tests\Feature;

use App\Models\MarketLedger;
use App\Models\MarketSeller;
use App\Models\MarketWithdrawal;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;
use App\Services\Market\MarketService;
use App\Services\Market\WithdrawalService;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W8.2 - penarikan saldo seller. */
class RinovaW82Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Rinova::setLineEnabled('market', true);
        Setting::set(WithdrawalService::SETTING_MIN, '50000');
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    /** Seller aktif dengan saldo: $available bisa ditarik, $held masih ditahan. */
    private function sellerWithBalance(int $available, int $held = 0): array
    {
        $user = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $seller = app(MarketService::class)->apply($user, ['store_name' => 'Toko W82', 'phone' => '0812', 'bank_name' => 'BCA',
            'bank_account_no' => '999888', 'bank_account_name' => 'Seller W82']);
        $seller->forceFill(['status' => 'approved'])->save();

        MarketLedger::create(['market_seller_id' => $seller->id, 'type' => 'credit', 'amount' => $available, 'description' => 'uji tersedia', 'available_at' => now()->subDay()]);
        if ($held) {
            MarketLedger::create(['market_seller_id' => $seller->id, 'type' => 'credit', 'amount' => $held, 'description' => 'uji ditahan', 'available_at' => now()->addDays(3)]);
        }

        return [$seller->fresh(), $user];
    }

    public function test_request_rules_and_balance_hold(): void
    {
        [$seller, $user] = $this->sellerWithBalance(200000, 100000);
        $svc = app(WithdrawalService::class);

        $this->assertSame(300000, $seller->balance());
        $this->assertSame(200000, $seller->availableBalance());

        foreach ([[10000, 'Minimal'], [250000, 'hanya']] as [$amount, $msg]) {
            try {
                $svc->request($seller, $amount, $user);
                $this->fail('harus ditolak: ' . $amount);
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }

        $wd = $svc->request($seller, 150000, $user);
        $this->assertMatchesRegularExpression('#^WD/\d{4}/\d{2}/\d{4}$#', $wd->number);
        $this->assertSame('BCA', $wd->bank_name);
        $this->assertSame(50000, $seller->fresh()->availableBalance());
        $this->assertSame(150000, $seller->fresh()->balance());

        $this->expectException(\RuntimeException::class);
        $svc->request($seller, 50000, $user); // masih ada yang diproses
    }

    public function test_seller_web_request_and_cancel(): void
    {
        [$seller, $user] = $this->sellerWithBalance(120000);

        $this->actingAs($user)->get(route('user.market.seller'))->assertOk()->assertSee('Ajukan penarikan')->assertSee('Rp 120.000');
        $this->actingAs($user)->post(route('user.market.withdrawals.store'), ['amount' => 100000])->assertSessionHas('success');
        $wd = MarketWithdrawal::where('market_seller_id', $seller->id)->first();
        $this->assertSame('requested', $wd->status);

        $other = User::factory()->create(['role' => 'user']);
        $this->actingAs($other)->post(route('user.market.withdrawals.cancel', $wd))->assertNotFound();

        $this->actingAs($user)->post(route('user.market.withdrawals.cancel', $wd))->assertSessionHas('success');
        $this->assertSame('cancelled', $wd->fresh()->status);
        $this->assertSame(120000, $seller->fresh()->availableBalance());
    }

    public function test_finance_approves_pays_and_rejects(): void
    {
        [$seller, $user] = $this->sellerWithBalance(300000);
        $wd = app(WithdrawalService::class)->request($seller, 100000, $user);
        $fin = $this->staff('keuangan');

        $this->actingAs($fin)->get(route('admin.market.withdrawals.index'))->assertOk()->assertSee($wd->number)->assertSee('999888');
        $this->actingAs($this->staff('admin'))->post(route('admin.market.withdrawals.process', $wd), ['action' => 'approve'])->assertForbidden();

        $this->actingAs($fin)->post(route('admin.market.withdrawals.process', $wd), ['action' => 'approve'])->assertSessionHas('success');
        $this->assertSame('approved', $wd->fresh()->status);
        $this->actingAs($fin)->post(route('admin.market.withdrawals.process', $wd), ['action' => 'paid'])->assertSessionHasErrors('transfer_ref');
        $this->actingAs($fin)->post(route('admin.market.withdrawals.process', $wd), ['action' => 'paid', 'transfer_ref' => 'BCA-0101'])->assertSessionHas('success');
        $wd->refresh();
        $this->assertSame('paid', $wd->status);
        $this->assertSame('BCA-0101', $wd->transfer_ref);
        $this->assertSame(200000, $seller->fresh()->balance());
        $this->assertTrue(Notification::where('user_id', $user->id)->where('title', 'Dana Ditransfer')->exists());
        $this->actingAs($fin)->post(route('admin.market.withdrawals.process', $wd), ['action' => 'reject', 'admin_note' => 'x'])->assertSessionHas('error');

        $wd2 = app(WithdrawalService::class)->request($seller->fresh(), 80000, $user);
        $this->actingAs($fin)->post(route('admin.market.withdrawals.process', $wd2), ['action' => 'reject'])->assertSessionHasErrors('admin_note');
        $this->actingAs($fin)->post(route('admin.market.withdrawals.process', $wd2), ['action' => 'reject', 'admin_note' => 'Nama rekening tidak sesuai'])->assertSessionHas('success');
        $this->assertSame('rejected', $wd2->fresh()->status);
        $this->assertSame(200000, $seller->fresh()->availableBalance());

        $this->actingAs($fin)->put(route('admin.market.withdrawals.settings'), ['minimum' => 25000])->assertSessionHas('success');
        $this->assertSame(25000, WithdrawalService::minimum());
    }
}