<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\Money;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** W0.4 - nomor dokumen, uang, audit log. DatabaseTransactions: aman untuk database lokal. */
class RinovaW04Test extends TestCase
{
    use DatabaseTransactions;

    public function test_document_number_increments_and_resets_per_month(): void
    {
        config(['rinova.documents.TST' => ['format' => 'TST/{Y}/{m}/{seq:4}', 'reset' => 'monthly']]);

        $jan = Carbon::create(2030, 1, 15, 10, 0, 0, 'Asia/Jakarta');
        $feb = Carbon::create(2030, 2, 1, 10, 0, 0, 'Asia/Jakarta');

        $this->assertSame('TST/2030/01/0001', DocumentNumber::next('TST', $jan));
        $this->assertSame('TST/2030/01/0002', DocumentNumber::next('tst', $jan));
        $this->assertSame('TST/2030/01/0003', DocumentNumber::preview('TST', $jan));
        $this->assertSame('TST/2030/02/0001', DocumentNumber::next('TST', $feb));
    }

    public function test_document_period_uses_wib(): void
    {
        config(['rinova.documents.TSD' => ['format' => 'TSD/{Y}{m}{d}/{seq:3}', 'reset' => 'daily']]);

        // 31 Jan 2030 20:00 UTC = 1 Feb 2030 03:00 WIB
        $utc = Carbon::create(2030, 1, 31, 20, 0, 0, 'UTC');

        $this->assertSame('TSD/20300201/001', DocumentNumber::next('TSD', $utc));
    }

    public function test_money_format_parse_terbilang(): void
    {
        $this->assertSame('Rp 1.250.000', Money::format(1250000));
        $this->assertSame('-Rp 5.000', Money::format(-5000));
        $this->assertSame('1.250.000', Money::format(1250000, false));
        $this->assertSame(1250000, Money::parse('Rp 1.250.000'));
        $this->assertSame(1250000, Money::parse('1.250.000,00'));
        $this->assertSame('satu juta dua ratus lima puluh ribu rupiah', Money::terbilang(1250000));
        $this->assertSame('sebelas ribu seratus sebelas', Money::terbilang(11111, false));
        $this->assertSame('nol rupiah', Money::terbilang(0));
    }

    public function test_admin_action_is_logged_without_secrets(): void
    {
        $admin = User::role('superadmin')->first();
        if (! $admin) {
            $this->markTestSkipped('Tidak ada superadmin di database lokal.');
        }

        // Validasi gagal (site_name kosong) -> tidak ada data yang berubah, tapi aksinya tercatat.
        $this->actingAs($admin)
            ->post(route('admin.settings.update'), ['site_name' => '', 'password' => 'rahasia'])
            ->assertStatus(302);

        $log = ActivityLog::query()->where('action', 'admin.settings.update')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(302, $log->status);
        $this->assertSame('[disembunyikan]', $log->properties['input']['password'] ?? null);
    }

    public function test_failed_admin_login_is_logged(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'tidak-ada@rinova.test', 'password' => 'salah123'])
            ->assertStatus(302);

        $log = ActivityLog::query()->where('action', 'auth.gagal')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('tidak-ada@rinova.test', $log->properties['email'] ?? null);
    }

    public function test_audit_command_runs(): void
    {
        $this->artisan('rinova:audit --limit=5')->assertExitCode(0);
    }
}