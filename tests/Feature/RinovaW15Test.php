<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W1.5 - halaman audit log. DatabaseTransactions: semua dibatalkan. */
class RinovaW15Test extends TestCase
{
    use DatabaseTransactions;

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function log(string $desc, int $status = 200, array $extra = []): ActivityLog
    {
        return ActivityLog::create(array_merge([
            'action' => 'tes.w15',
            'description' => $desc,
            'status' => $status,
            'properties' => ['contoh' => 'nilai'],
        ], $extra));
    }

    public function test_index_lists_and_filters(): void
    {
        $tag = 'W15-' . Str::upper(Str::random(6));
        $this->log("$tag berhasil", 200);
        $this->log("$tag gagal", 422);
        $super = $this->staff('superadmin');

        $this->actingAs($super)->get(route('admin.audit-logs.index', ['q' => $tag]))
            ->assertOk()->assertSee("$tag berhasil")->assertSee("$tag gagal");

        $this->actingAs($super)->get(route('admin.audit-logs.index', ['q' => $tag, 'status' => 'gagal']))
            ->assertOk()->assertSee("$tag gagal")->assertDontSee("$tag berhasil");

        $this->actingAs($super)->get(route('admin.audit-logs.index', ['grup' => 'tes', 'q' => $tag]))
            ->assertOk()->assertSee("$tag berhasil");
    }

    public function test_date_filter_uses_wib_days(): void
    {
        $tag = 'W15D-' . Str::upper(Str::random(6));
        // 31 Des 2026 18:00 UTC = 1 Jan 2027 01:00 WIB
        $log = $this->log("$tag isi");
        $log->forceFill(['created_at' => Carbon::parse('2026-12-31 18:00:00', 'UTC')])->save();
        $super = $this->staff('superadmin');

        $this->actingAs($super)->get(route('admin.audit-logs.index', ['q' => $tag, 'dari' => '2027-01-01', 'sampai' => '2027-01-01']))
            ->assertSee("$tag isi");
        $this->actingAs($super)->get(route('admin.audit-logs.index', ['q' => $tag, 'dari' => '2026-12-31', 'sampai' => '2026-12-31']))
            ->assertDontSee("$tag isi");
    }

    public function test_show_and_export(): void
    {
        $tag = 'W15E-' . Str::upper(Str::random(6));
        $log = $this->log($tag);
        $super = $this->staff('superadmin');

        $this->actingAs($super)->get(route('admin.audit-logs.show', $log))
            ->assertOk()->assertSee($tag)->assertSee('contoh');

        $res = $this->actingAs($super)->get(route('admin.audit-logs.export', ['q' => $tag]));
        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Waktu (WIB)', $csv);
        $this->assertStringContainsString($tag, $csv);
        $this->assertTrue(ActivityLog::where('action', 'auditlog.export')->exists());
    }

    public function test_requires_auditlog_permission(): void
    {
        $admin = $this->staff('admin');
        Role::findByName('admin')->revokePermissionTo('auditlog.lihat');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin->fresh())->get(route('admin.audit-logs.index'))->assertForbidden();
    }
}