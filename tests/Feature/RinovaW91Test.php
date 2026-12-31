<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EcosystemStats;
use App\Support\HealthCheck;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W9.1 - ringkasan ekosistem, kesehatan sistem, daftar endpoint API. */
class RinovaW91Test extends TestCase
{
    use DatabaseTransactions;

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    public function test_ecosystem_stats_have_every_line(): void
    {
        $data = EcosystemStats::build();

        foreach (['payments', 'academy', 'pay', 'tech', 'digital', 'market'] as $key) {
            $this->assertArrayHasKey($key, $data);
            $this->assertNotEmpty($data[$key], "statistik $key kosong (query gagal?)");
        }
        $this->assertIsInt($data['market']['withdrawals']);
        $this->assertIsArray($data['payments']['by_line']);
    }

    public function test_health_check_rows_and_no_secrets(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-RAHASIA123', 'services.digiflazz.api_key' => 'dfRAHASIA456']);
        $rows = HealthCheck::run();

        $this->assertNotEmpty($rows);
        foreach ($rows as $r) {
            $this->assertContains($r['status'], ['OK', 'AWAS', 'GAGAL']);
        }
        $flat = json_encode($rows);
        $this->assertStringNotContainsString('RAHASIA', $flat);

        $s = HealthCheck::summary($rows);
        $this->assertSame(count($rows), $s['ok'] + $s['warn'] + $s['fail']);
    }

    public function test_heartbeat_marks_cron_ok(): void
    {
        Cache::forget(HealthCheck::HEARTBEAT_KEY);
        $cron = collect(HealthCheck::run())->firstWhere('name', 'Cron scheduler');
        $this->assertSame('AWAS', $cron['status']);

        HealthCheck::beat();
        $cron = collect(HealthCheck::run())->firstWhere('name', 'Cron scheduler');
        $this->assertSame('OK', $cron['status']);
    }

    public function test_health_command_runs(): void
    {
        $code = Artisan::call('rinova:health');
        $this->assertContains($code, [0, 1]);
        $this->assertStringContainsString('Cron scheduler', Artisan::output());
    }

    public function test_dashboard_shows_ecosystem_and_health_page_permission(): void
    {
        $super = $this->staff('superadmin');
        $this->actingAs($super)->get(route('admin.dashboard', ['refresh' => 1]))
            ->assertOk()->assertSee('Ekosistem RINOVA')->assertSee('QRIS masuk');
        $this->actingAs($super)->get(route('admin.system.health'))->assertOk()->assertSee('Cron scheduler');

        $fin = $this->staff('keuangan');
        $this->actingAs($fin)->get(route('admin.dashboard'))->assertOk()->assertSee('QRIS masuk');
        $this->actingAs($fin)->get(route('admin.system.health'))->assertForbidden();
    }

    public function test_api_docs_written(): void
    {
        $rel = 'storage/framework/testing/api_endpoints_test.md';
        Artisan::call('rinova:api-docs', ['--path' => $rel]);
        $md = File::get(base_path($rel));
        File::delete(base_path($rel));

        $this->assertStringContainsString('/api/v1/auth/login', $md);
        $this->assertStringContainsString('Rinova Market', $md);
        $this->assertStringContainsString('webhook (server ke server)', $md);
        $this->assertStringContainsString('Bearer token', $md);
    }
}