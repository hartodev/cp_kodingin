<?php

namespace Tests\Feature;

use App\Models\TechLead;
use App\Models\TechQuotation;
use App\Models\User;
use App\Services\Tech\TechService;
use App\Support\AdminBadges;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W6.1 - Rinova Tech: konsultasi dan penawaran. */
class RinovaW61Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Rinova::setLineEnabled('tech', true);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles([$role]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function leadData(array $extra = []): array
    {
        return $extra + [
            'name' => 'Klien W61', 'email' => 'klien-' . Str::lower(Str::random(6)) . '@contoh.test', 'whatsapp' => '0812 3456 7890',
            'company' => 'PT Uji', 'service' => 'web', 'budget' => '5_15', 'timeline' => '1_3',
            'description' => 'Butuh aplikasi kasir untuk tiga cabang dengan laporan harian.',
        ];
    }

    private function sentQuotation(string $email, array $extra = []): TechQuotation
    {
        $admin = $this->staff('superadmin');
        $tech = app(TechService::class);
        $lead = $tech->createLead($this->leadData(['email' => $email]));
        $q = $tech->saveQuotation(new TechQuotation(), $extra + [
            'title' => 'Aplikasi kasir W61', 'client_name' => 'Klien W61', 'client_email' => $email,
            'valid_until' => now()->addDays(7)->toDateString(), 'dp_percent' => 50, 'discount' => 0, 'tax_percent' => 0,
            'items' => [['description' => 'Paket kasir', 'qty' => 1, 'unit' => 'paket', 'unit_price' => 3000000]],
        ], $admin, $lead);

        return $tech->send($q, $admin)->fresh();
    }

    public function test_public_form_creates_lead(): void
    {
        Rinova::setLineEnabled('tech', false);
        $this->get(route('tech.index'))->assertNotFound();
        Rinova::setLineEnabled('tech', true);

        $this->get(route('tech.index'))->assertOk()->assertSee('Ajukan konsultasi');

        $data = $this->leadData();
        $this->post(route('tech.store'), $data)->assertRedirect(route('tech.index'))->assertSessionHas('success');
        $lead = TechLead::where('email', $data['email'])->first();
        $this->assertNotNull($lead);
        $this->assertSame('new', $lead->status);
        $this->assertMatchesRegularExpression('#^LEAD/\d{4}/\d{2}/\d{4}$#', $lead->number);
        $this->assertSame('https://wa.me/6281234567890?text=Halo', $lead->whatsappUrl('Halo'));

        AdminBadges::flush();
        $this->assertGreaterThanOrEqual(1, AdminBadges::all()['tech_leads']);

        // Bot (honeypot terisi) dan data tidak valid.
        $bot = $this->leadData(['website' => 'http://spam']);
        $this->post(route('tech.store'), $bot)->assertRedirect();
        $this->assertFalse(TechLead::where('email', $bot['email'])->exists());
        $this->post(route('tech.store'), $this->leadData(['description' => 'pendek']))->assertSessionHasErrors('description');
    }

    public function test_quotation_totals(): void
    {
        $admin = $this->staff('superadmin');
        $q = app(TechService::class)->saveQuotation(new TechQuotation(), [
            'title' => 'Total W61', 'client_name' => 'A', 'client_email' => 'a@contoh.test', 'valid_until' => null,
            'dp_percent' => 50, 'discount' => 500000, 'tax_percent' => 11,
            'items' => [
                ['description' => 'Modul A', 'qty' => 2, 'unit' => 'modul', 'unit_price' => 1000000],
                ['description' => 'Modul B', 'qty' => 1, 'unit' => '', 'unit_price' => 500000],
                ['description' => '', 'qty' => 1, 'unit_price' => 999],
            ],
        ], $admin);

        $this->assertSame(2, $q->items->count());
        $this->assertSame(2500000, $q->subtotal);
        $this->assertSame(220000, $q->tax);
        $this->assertSame(2220000, $q->total);
        $this->assertSame(1110000, $q->dpAmount());
        $this->assertMatchesRegularExpression('#^QUO/\d{4}/\d{2}/\d{4}$#', $q->number);
        $this->assertSame('draft', $q->status);
    }

    public function test_admin_lead_to_quotation_flow(): void
    {
        $lead = app(TechService::class)->createLead($this->leadData());
        $admin = $this->staff('admin');

        $this->actingAs($admin)->get(route('admin.tech.leads.index'))->assertOk()->assertSee($lead->number);
        $this->actingAs($admin)->get(route('admin.tech.leads.show', $lead))->assertOk()->assertSee('Buat penawaran');
        $this->actingAs($this->staff('keuangan'))->get(route('admin.tech.leads.index'))->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.tech.leads.update', $lead), ['status' => 'contacted', 'admin_note' => 'Sudah ditelepon'])
            ->assertSessionHas('success');
        $this->assertSame('contacted', $lead->fresh()->status);

        $res = $this->actingAs($admin)->post(route('admin.tech.leads.quote', $lead));
        $q = TechQuotation::where('tech_lead_id', $lead->id)->first();
        $res->assertRedirect(route('admin.tech.quotations.edit', $q));
        $this->assertSame('quoted', $lead->fresh()->status);
        $this->assertSame($lead->email, $q->client_email);

        $this->actingAs($admin)->get(route('admin.tech.quotations.edit', $q))->assertOk()->assertSee('Tambah item');
        $this->actingAs($admin)->post(route('admin.tech.quotations.send', $q))->assertSessionHas('error'); // harga masih 0

        $this->actingAs($admin)->put(route('admin.tech.quotations.update', $q), [
            'title' => 'Aplikasi kasir', 'client_name' => $lead->name, 'client_email' => $lead->email,
            'dp_percent' => 40, 'discount' => 0, 'tax_percent' => 0, 'valid_until' => now()->addDays(10)->toDateString(),
            'items' => [['description' => 'Kasir 3 cabang', 'qty' => 1, 'unit' => 'paket', 'unit_price' => 7500000]],
        ])->assertRedirect(route('admin.tech.quotations.show', $q));
        $this->assertSame(7500000, $q->fresh()->total);

        $this->actingAs($admin)->post(route('admin.tech.quotations.send', $q))->assertSessionHas('success');
        $this->assertSame('sent', $q->fresh()->status);
        $this->actingAs($admin)->get(route('admin.tech.quotations.show', $q))->assertOk()->assertSee($q->fresh()->publicUrl(), false);
        $this->actingAs($admin)->delete(route('admin.tech.quotations.destroy', $q))->assertSessionHas('error');
    }

    public function test_client_accepts_with_matching_email(): void
    {
        $email = 'acc-' . Str::lower(Str::random(6)) . '@contoh.test';
        $q = $this->sentQuotation($email);
        $url = route('tech.quotation', $q->public_token);

        $this->get($url)->assertOk()->assertSee($q->number)->assertSee('Rp 3.000.000')->assertSee('Masuk');
        $this->post(route('tech.quotation.accept', $q->public_token))->assertRedirect(route('auth.login'));

        $other = User::factory()->create(['role' => 'user', 'email' => 'lain-' . Str::random(5) . '@contoh.test']);
        $this->actingAs($other)->get($url)->assertOk()->assertSee('Masuk dengan email tersebut', false);
        $this->actingAs($other)->post(route('tech.quotation.accept', $q->public_token))->assertSessionHas('error');
        $this->assertSame('sent', $q->fresh()->status);

        $client = User::factory()->create(['role' => 'user', 'email' => strtoupper($email)]);
        $this->actingAs($client)->post(route('tech.quotation.accept', $q->public_token), ['note' => 'Siap mulai'])
            ->assertRedirect($url)->assertSessionHas('success');

        $q->refresh();
        $this->assertSame('accepted', $q->status);
        $this->assertSame($client->id, $q->user_id);
        $this->assertSame('won', $q->lead->status);
        $this->assertTrue($client->fresh()->hasRole('klien'));

        $this->actingAs($client)->post(route('tech.quotation.accept', $q->public_token))->assertSessionHas('error');
        $this->actingAs($client)->get($url)->assertOk()->assertSee('Disetujui');
    }

    public function test_reject_expired_staff_and_bad_token(): void
    {
        $email = 'rej-' . Str::lower(Str::random(6)) . '@contoh.test';
        $q = $this->sentQuotation($email);
        $client = User::factory()->create(['role' => 'user', 'email' => $email]);

        $this->actingAs($client)->post(route('tech.quotation.reject', $q->public_token), ['note' => 'Terlalu mahal'])->assertSessionHas('success');
        $this->assertSame('rejected', $q->fresh()->status);
        $this->assertSame('lost', $q->fresh()->lead->status);

        $email2 = 'exp-' . Str::lower(Str::random(6)) . '@contoh.test';
        $old = $this->sentQuotation($email2);
        $old->forceFill(['valid_until' => now()->subDays(3)->toDateString()])->save();
        $old->refresh();
        $this->assertSame('expired', $old->effectiveStatus());
        $client2 = User::factory()->create(['role' => 'user', 'email' => $email2]);
        $this->actingAs($client2)->post(route('tech.quotation.accept', $old->public_token))->assertSessionHas('error');
        $this->actingAs($client2)->get(route('tech.quotation', $old->public_token))->assertOk()->assertSee('Masa berlaku');

        $email3 = 'stf-' . Str::lower(Str::random(6)) . '@contoh.test';
        $q3 = $this->sentQuotation($email3);
        $staff = User::factory()->create(['role' => 'admin', 'email' => $email3]);
        $this->actingAs($staff)->post(route('tech.quotation.accept', $q3->public_token))->assertSessionHas('error');

        $this->get('/tech/quotation/' . str_repeat('x', 48))->assertNotFound();
        $this->get('/tech/quotation/bad!')->assertNotFound();

        $draft = app(TechService::class)->draftFromLead(app(TechService::class)->createLead($this->leadData()), $this->staff('superadmin'));
        $this->get(route('tech.quotation', $draft->public_token))->assertNotFound();
    }
}