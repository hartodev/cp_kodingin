<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Payment;
use App\Models\TechInvoice;
use App\Models\TechProject;
use App\Models\TechQuotation;
use App\Models\User;
use App\Services\Payment\MidtransClient;
use App\Services\Tech\ProjectService;
use App\Services\Tech\TechService;
use App\Support\Rinova;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W6.2 - Rinova Tech: proyek, tahapan, invoice DP/pelunasan. Midtrans dipalsukan. */
class RinovaW62Test extends TestCase
{
    use DatabaseTransactions;

    private ?array $midtransStatus = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => 'SB-Mid-server-TESTW62', 'services.midtrans.is_production' => false, 'services.midtrans.verify_status' => true]);
        Rinova::setLineEnabled('tech', true);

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

    /** @return array{0: TechProject, 1: User} */
    private function acceptedProject(int $dp = 50): array
    {
        $email = 'w62-' . Str::lower(Str::random(6)) . '@contoh.test';
        $tech = app(TechService::class);
        $admin = $this->admin();
        $lead = $tech->createLead(['name' => 'Klien W62', 'email' => $email, 'whatsapp' => '081200000062', 'service' => 'web',
            'description' => 'Aplikasi pemesanan untuk restoran dengan menu online.']);
        $q = $tech->saveQuotation(new TechQuotation(), [
            'title' => 'Aplikasi restoran W62', 'client_name' => 'Klien W62', 'client_email' => $email,
            'valid_until' => now()->addDays(7)->toDateString(), 'dp_percent' => $dp, 'discount' => 0, 'tax_percent' => 0,
            'items' => [
                ['description' => 'Menu online', 'qty' => 1, 'unit' => 'modul', 'unit_price' => 4000000],
                ['description' => 'Panel dapur', 'qty' => 1, 'unit' => 'modul', 'unit_price' => 6000000],
            ],
        ], $admin, $lead);
        $tech->send($q, $admin);
        $client = User::factory()->create(['role' => 'user', 'email' => $email, 'email_verified_at' => now()]);
        $tech->accept($q->fresh(), $client);

        return [TechProject::where('tech_quotation_id', $q->id)->firstOrFail(), $client];
    }

    private function settle(Payment $payment): void
    {
        $this->midtransStatus = ['transaction_status' => 'settlement', 'gross_amount' => $payment->total() . '.00'];
        $gross = $payment->total() . '.00';
        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => '200', 'gross_amount' => $gross, 'transaction_status' => 'settlement',
            'signature_key' => app(MidtransClient::class)->sign($payment->provider_order_id, '200', $gross),
        ])->assertOk();
    }

    public function test_accept_creates_project_milestones_and_dp_invoice(): void
    {
        [$project, $client] = $this->acceptedProject(50);

        $this->assertSame('waiting_dp', $project->status);
        $this->assertSame($client->id, $project->user_id);
        $this->assertSame(10000000, $project->contract_value);
        $this->assertMatchesRegularExpression('#^PRJ/\d{4}/\d{2}/\d{4}$#', $project->number);
        $this->assertSame(['Menu online', 'Panel dapur', 'Uji coba dan serah terima'], $project->milestones->pluck('title')->all());

        $dp = $project->invoices()->first();
        $this->assertSame('dp', $dp->type);
        $this->assertSame(5000000, $dp->amount);
        $this->assertSame('unpaid', $dp->status);
        $this->assertMatchesRegularExpression('#^INV/\d{4}/\d{2}/\d{4}$#', $dp->number);
        $this->assertTrue(Notification::where('user_id', $client->id)->where('title', 'Invoice Baru')->exists());

        // Dipanggil ulang: tidak membuat proyek kedua.
        $again = app(ProjectService::class)->createFromQuotation($project->quotation);
        $this->assertSame($project->id, $again->id);
        $this->assertSame(1, TechProject::where('tech_quotation_id', $project->tech_quotation_id)->count());
    }

    public function test_dp_zero_and_full_payment_variants(): void
    {
        [$noDp] = $this->acceptedProject(0);
        $this->assertSame('in_progress', $noDp->status);
        $this->assertSame(0, $noDp->invoices()->count());

        [$full] = $this->acceptedProject(100);
        $this->assertSame('full', $full->invoices()->first()->type);
        $this->assertSame(10000000, $full->invoices()->first()->amount);
    }

    public function test_client_pays_dp_with_qris_and_project_starts(): void
    {
        [$project, $client] = $this->acceptedProject(50);
        $dp = $project->invoices()->first();

        $this->actingAs($client)->get(route('user.tech.index'))->assertOk()->assertSee($project->title);
        $this->actingAs($client)->get(route('user.tech.project', $project))->assertOk()->assertSee('Menu online')->assertSee($dp->number);
        $this->actingAs($client)->get(route('user.tech.invoice', $dp))->assertOk()->assertSee('Bayar dengan QRIS')->assertSee('Rp 5.000.000');
        $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('user.tech.invoice', $dp))->assertNotFound();

        $res = $this->actingAs($client)->post(route('user.tech.invoice.pay', $dp));
        $payment = $dp->payments()->first();
        $res->assertRedirect(route('user.payments.show', $payment));
        $this->assertSame('tech_invoice', $payment->purpose);
        $this->assertSame('tech', $payment->line);
        $this->assertSame(5000000, $payment->amount);

        $this->settle($payment);

        $dp->refresh();
        $project->refresh();
        $this->assertSame('paid', $dp->status);
        $this->assertSame('qris', $dp->paid_via);
        $this->assertSame('in_progress', $project->status);
        $this->assertNotNull($project->start_date);
        $this->assertTrue(Notification::where('user_id', $client->id)->where('title', 'Pembayaran Diterima')->exists());
        $this->actingAs($client)->get(route('user.payments.show', $payment))->assertOk()->assertSee('Lihat invoice');
    }

    public function test_admin_manages_project_and_final_invoice(): void
    {
        [$project, $client] = $this->acceptedProject(50);
        $admin = $this->admin('admin');
        $dp = $project->invoices()->first();

        $this->actingAs($admin)->get(route('admin.tech.projects.index'))->assertOk()->assertSee($project->number);
        $this->actingAs($admin)->get(route('admin.tech.projects.show', $project))->assertOk()->assertSee('Tandai lunas');
        $this->actingAs($this->admin('keuangan'))->get(route('admin.tech.projects.index'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.tech.invoices.paid', $dp), [])->assertSessionHasErrors('paid_note');
        $this->actingAs($admin)->post(route('admin.tech.invoices.paid', $dp), ['paid_note' => 'Transfer BCA 1 Jan'])->assertSessionHas('success');
        $this->assertSame('manual', $dp->fresh()->paid_via);
        $this->assertSame('in_progress', $project->fresh()->status);

        $m = $project->milestones()->first();
        $this->actingAs($admin)->patch(route('admin.tech.milestones.status', $m), ['status' => 'done'])->assertSessionHas('success');
        $this->assertSame(33, $project->fresh()->progress);
        $this->actingAs($admin)->post(route('admin.tech.projects.milestones.store', $project), ['title' => 'Pelatihan staf'])->assertSessionHas('success');
        $this->assertSame(25, $project->fresh()->progress);

        $this->actingAs($admin)->post(route('admin.tech.projects.updates.store', $project), ['body' => 'Menu online sudah bisa dicoba.', 'visible_to_client' => '1']);
        $this->actingAs($admin)->post(route('admin.tech.projects.updates.store', $project), ['body' => 'Catatan rahasia tim.']);
        $this->actingAs($client)->get(route('user.tech.project', $project))->assertOk()
            ->assertSee('Menu online sudah bisa dicoba.')->assertDontSee('Catatan rahasia tim.');

        $this->actingAs($admin)->post(route('admin.tech.projects.invoices.store', $project), ['type' => 'final'])->assertSessionHas('success');
        $final = $project->invoices()->where('type', 'final')->first();
        $this->assertSame(5000000, $final->amount);
        $this->actingAs($admin)->post(route('admin.tech.projects.invoices.store', $project), ['type' => 'final'])->assertSessionHas('error');
        $this->actingAs($admin)->post(route('admin.tech.projects.invoices.store', $project), ['type' => 'other', 'amount' => 500])->assertSessionHas('error');

        $this->actingAs($admin)->put(route('admin.tech.projects.update', $project), [
            'title' => $project->title, 'status' => 'completed', 'manager_id' => $admin->id,
        ])->assertSessionHas('success');
        $project->refresh();
        $this->assertSame(100, $project->progress);
        $this->assertNotNull($project->completed_at);
        $this->assertTrue(Notification::where('user_id', $client->id)->where('title', 'Proyek Selesai')->exists());

        $this->actingAs($admin)->post(route('admin.tech.invoices.cancel', $final))->assertSessionHas('success');
        $this->assertSame('cancelled', $final->fresh()->status);
        $this->assertSame(5000000, $project->fresh()->unbilled());
    }

    public function test_api_projects_and_pay(): void
    {
        [$project, $client] = $this->acceptedProject(50);
        $dp = $project->invoices()->first();

        Sanctum::actingAs($client);
        $this->getJson('/api/v1/tech/projects')->assertOk()->assertJsonPath('data.0.number', $project->number)->assertJsonPath('data.0.unpaid_count', 1);
        $this->getJson("/api/v1/tech/projects/{$project->id}")->assertOk()
            ->assertJsonPath('data.milestones.0.title', 'Menu online')
            ->assertJsonPath('data.invoices.0.can_pay', true);
        $this->postJson("/api/v1/tech/invoices/{$dp->id}/pay")->assertOk()->assertJsonPath('data.payment.status', 'pending');

        Sanctum::actingAs(User::factory()->create(['role' => 'user']));
        $this->getJson("/api/v1/tech/projects/{$project->id}")->assertNotFound();
        $this->postJson("/api/v1/tech/invoices/{$dp->id}/pay")->assertNotFound();
    }
}