<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminDashboard;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** W1.2 - dashboard admin. DatabaseTransactions: semua perubahan dibatalkan. */
class RinovaW12Test extends TestCase
{
    use DatabaseTransactions;

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);

        return $user->fresh();
    }

    public function test_superadmin_dashboard_shows_all_panels(): void
    {
        $this->actingAs($this->staff('superadmin'))
            ->get(route('admin.dashboard', ['refresh' => 1]))
            ->assertOk()
            ->assertSee('30 hari terakhir')
            ->assertSee('Perlu ditindaklanjuti')
            ->assertSee('Kursus aktif')
            ->assertSee('Member terbaru')
            ->assertSee('Lini RINOVA')
            ->assertSee('Rinova Pay')
            ->assertSee('Aktivitas admin');
    }

    public function test_finance_dashboard_hides_other_panels(): void
    {
        $this->actingAs($this->staff('keuangan'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Order bulan ini')
            ->assertSee('Order terbaru')
            ->assertDontSee('Kursus aktif')
            ->assertDontSee('Member terbaru')
            ->assertDontSee('Kursus terpopuler');
    }

    public function test_trend_percentage(): void
    {
        $this->assertSame(100, AdminDashboard::trend(10, 5));
        $this->assertSame(-50, AdminDashboard::trend(5, 10));
        $this->assertSame(0, AdminDashboard::trend(0, 0));
        $this->assertNull(AdminDashboard::trend(3, 0));
    }

    public function test_chart_counts_today_in_wib(): void
    {
        $before = AdminDashboard::build();
        $this->assertCount(AdminDashboard::DAYS, $before['chart']['rows']);

        $member = User::factory()->create(['role' => 'user']);
        DB::table('orders')->insert([
            'invoice_id' => 'TEST-' . Str::upper(Str::random(10)),
            'user_id' => $member->id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $after = AdminDashboard::build();
        $today = $after['chart']['rows'][AdminDashboard::DAYS - 1];

        $this->assertSame(\App\Support\Rinova::localTime(now())->format('Y-m-d'), $today['date']);
        $this->assertSame($before['chart']['total_orders'] + 1, $after['chart']['total_orders']);
        $this->assertSame($before['chart']['total_users'] + 1, $after['chart']['total_users']);
        $this->assertSame($before['stats']['orders_month'] + 1, $after['stats']['orders_month']);
    }
}