<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payment\MidtransClient;
use App\Services\Payment\PaymentService;
use App\Support\OrderFlow;
use App\Support\ShopPresenter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** W4.2 - kursus berbayar QRIS + YouTube. Midtrans dipalsukan (Http::fake). */
class RinovaW42Test extends TestCase
{
    use DatabaseTransactions;

    private ?array $statusReply = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key'    => 'SB-Mid-server-TESTW42',
            'services.midtrans.is_production' => false,
            'services.midtrans.verify_status' => true,
        ]);

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            if (str_ends_with($url, '/v2/charge')) {
                $order = $request->data()['transaction_details']['order_id'];

                return Http::response([
                    'status_code' => '201', 'transaction_id' => 'trx-' . $order, 'order_id' => $order,
                    'transaction_status' => 'pending', 'qr_string' => 'QRIS-' . $order,
                    'actions' => [['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/' . $order . '/qr-code']],
                    'expiry_time' => now()->setTimezone('Asia/Jakarta')->addMinutes(30)->format('Y-m-d H:i:s'),
                ], 200);
            }
            if (str_ends_with($url, '/expire')) {
                return Http::response(['status_code' => '407', 'transaction_status' => 'expire'], 200);
            }
            if (str_ends_with($url, '/status')) {
                if ($this->statusReply === null) {
                    return Http::response(['status_code' => '404'], 404);
                }
                preg_match('#/v2/([^/]+)/status$#', $url, $m);

                return Http::response($this->statusReply + ['status_code' => '200', 'order_id' => rawurldecode($m[1] ?? ''), 'fraud_status' => 'accept'], 200);
            }

            return Http::response(['status_code' => '500'], 500);
        });
    }

    private function member(): User
    {
        return User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    }

    private function superadmin(): User
    {
        $user = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $user->syncRoles(['superadmin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function course(string $method, int $price = 0): Course
    {
        $owner = User::query()->orderBy('id')->first() ?? $this->member();

        return Course::create([
            'user_id'       => $owner->id,
            'title'         => 'W42 ' . $method . ' ' . Str::upper(Str::random(5)),
            'slug'          => 'w42-' . $method . '-' . Str::lower(Str::random(8)),
            'status'        => 'active',
            'access_method' => $method,
            'price'         => $price,
        ])->fresh();
    }

    private function settle(Payment $payment, string $status = 'settlement'): void
    {
        $this->statusReply = ['transaction_status' => $status, 'gross_amount' => $payment->total() . '.00'];
        $code = $status === 'settlement' ? '200' : '202';
        $gross = $payment->total() . '.00';

        $this->postJson(route('api.v1.payments.midtrans.notify'), [
            'order_id' => $payment->provider_order_id, 'status_code' => $code, 'gross_amount' => $gross,
            'transaction_status' => $status,
            'signature_key' => app(MidtransClient::class)->sign($payment->provider_order_id, $code, $gross),
        ])->assertOk();
    }

    public function test_course_access_method_keeps_legacy_flag_in_sync(): void
    {
        $this->assertFalse($this->course('qris', 50000)->require_youtube_subscribe);
        $this->assertTrue($this->course('both', 50000)->require_youtube_subscribe);
        $this->assertFalse($this->course('free')->require_youtube_subscribe);

        $legacy = Course::create([
            'user_id' => User::query()->orderBy('id')->value('id') ?? $this->member()->id,
            'title' => 'W42 legacy', 'slug' => 'w42-legacy-' . Str::lower(Str::random(8)),
            'status' => 'active', 'require_youtube_subscribe' => false,
        ])->fresh();
        $this->assertSame('free', $legacy->access_method);

        $legacy->update(['require_youtube_subscribe' => true]);
        $this->assertSame('youtube', $legacy->fresh()->access_method);

        $qris = $this->course('qris', 49000);
        $this->assertSame('Rp 49.000', $qris->priceLabel());
        $this->assertSame(49000, ShopPresenter::access($qris)['price']);
        $this->assertSame('GRATIS', $this->course('youtube')->priceLabel());
    }

    public function test_checkout_options_one_method_per_order(): void
    {
        $yt = $this->course('youtube');
        $both = $this->course('both', 30000);
        $qris = $this->course('qris', 50000);
        $free = $this->course('free');

        $this->assertSame(['free'], OrderFlow::checkoutOptions(collect([$free]))['methods']);
        $this->assertSame(['youtube'], OrderFlow::checkoutOptions(collect([$yt, $both, $free]))['methods']);
        $this->assertSame(['youtube', 'qris'], OrderFlow::checkoutOptions(collect([$both]))['methods']);

        $opt = OrderFlow::checkoutOptions(collect([$both, $qris]));
        $this->assertSame(['qris'], $opt['methods']);
        $this->assertSame(80000, $opt['total']);

        $mixed = OrderFlow::checkoutOptions(collect([$yt, $qris]));
        $this->assertSame([], $mixed['methods']);
        $this->assertStringContainsString('terpisah', $mixed['message']);

        $this->assertSame(['youtube', null], OrderFlow::resolveMethod(collect([$both])));
        $this->assertSame([null, 'Ada kursus yang tidak bisa dibayar dengan QRIS.'], OrderFlow::resolveMethod(collect([$yt]), 'qris'));

        config(['services.midtrans.server_key' => '']);
        $this->assertSame(['youtube'], OrderFlow::checkoutOptions(collect([$both]))['methods']);
        $this->assertStringContainsString('belum tersedia', OrderFlow::checkoutOptions(collect([$qris]))['message']);
    }

    public function test_api_qris_checkout_pay_and_access(): void
    {
        $user = $this->member();
        $course = $this->course('qris', 50000);
        Sanctum::actingAs($user);

        $res = $this->postJson('/api/v1/checkout', ['course_ids' => [$course->id], 'method' => 'qris'])
            ->assertCreated()
            ->assertJsonPath('data.payment_method', 'qris')
            ->assertJsonPath('data.total', 50000)
            ->assertJsonPath('data.status_label', 'Menunggu pembayaran')
            ->assertJsonPath('data.items.0.price', 50000)
            ->assertJsonPath('data.actions.can_pay', true)
            ->assertJsonPath('data.actions.can_submit_verification', false)
            ->assertJsonPath('data.payment.status', 'pending');
        $this->assertNotNull($res->json('data.payment.qr_url'));

        $order = Order::findOrFail($res->json('data.id'));
        $payment = $order->payments()->first();
        $this->assertSame('course_order', $payment->purpose);
        $this->assertSame(50000, $payment->amount);

        // Verifikasi YouTube tidak berlaku untuk order QRIS.
        $this->postJson("/api/v1/orders/{$order->id}/verification", [])->assertStatus(422);

        $this->settle($payment);

        $order->refresh();
        $this->assertSame('verified', $order->status);
        $this->assertTrue($user->fresh()->isEnrolled($course->id));
        $this->assertTrue(Notification::where('user_id', $user->id)->where('title', 'Pembayaran Diterima')->exists());

        $this->getJson("/api/v1/orders/{$order->id}")->assertOk()
            ->assertJsonPath('data.actions.can_learn', true)
            ->assertJsonPath('data.payment.status', 'paid');

        // Notifikasi berulang tidak membuat enrollment ganda.
        $this->settle($payment);
        $this->assertSame(1, Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->count());
    }

    public function test_old_client_without_method_still_works(): void
    {
        $user = $this->member();
        Sanctum::actingAs($user);

        $yt = $this->course('youtube');
        $this->postJson('/api/v1/checkout', ['course_ids' => [$yt->id]])->assertCreated()
            ->assertJsonPath('data.payment_method', 'youtube')
            ->assertJsonPath('data.status_label', 'Menunggu subscribe')
            ->assertJsonPath('data.actions.can_submit_verification', true);

        $qris = $this->course('qris', 25000);
        $this->postJson('/api/v1/checkout', ['course_ids' => [$qris->id]])->assertCreated()
            ->assertJsonPath('data.payment_method', 'qris');

        $free = $this->course('free');
        $this->postJson('/api/v1/checkout', ['course_ids' => [$free->id]])->assertCreated()
            ->assertJsonPath('data.status', 'verified');

        $a = $this->course('youtube');
        $b = $this->course('qris', 25000);
        $this->postJson('/api/v1/checkout', ['course_ids' => [$a->id, $b->id]])->assertStatus(422)
            ->assertJsonPath('status', false);
    }

    public function test_pay_again_after_expiry_and_cancel_closes_qr(): void
    {
        $user = $this->member();
        Sanctum::actingAs($user);
        $course = $this->course('qris', 30000);

        $id = $this->postJson('/api/v1/checkout', ['course_ids' => [$course->id], 'method' => 'qris'])->assertCreated()->json('data.id');
        $order = Order::findOrFail($id);
        $first = $order->payments()->first();

        $this->postJson("/api/v1/orders/{$id}/pay")->assertOk();
        $this->assertSame(1, $order->payments()->count(), 'QR aktif dipakai lagi');

        $first->forceFill(['status' => Payment::EXPIRED])->save();
        $this->postJson("/api/v1/orders/{$id}/pay")->assertOk()->assertJsonPath('data.payment.status', 'pending');
        $this->assertSame(2, $order->payments()->count());

        $this->postJson("/api/v1/orders/{$id}/cancel", ['back_to_cart' => true])->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(Payment::CANCELLED, $order->payments()->first()->status);
        $this->assertTrue(Cart::where('user_id', $user->id)->where('course_id', $course->id)->exists());
        Http::assertSent(fn(HttpRequest $r) => str_ends_with($r->url(), '/expire'));

        $this->postJson("/api/v1/orders/{$id}/pay")->assertStatus(422);
    }

    public function test_refund_revokes_access(): void
    {
        $user = $this->member();
        $course = $this->course('qris', 20000);
        $order = OrderFlow::createOrder($user, collect([$course]), 'qris');
        $payment = OrderFlow::startPayment($order);

        $this->settle($payment);
        $this->assertTrue($user->fresh()->isEnrolled($course->id));

        $this->settle($payment->fresh(), 'refund');
        $this->assertSame(Payment::REFUNDED, $payment->fresh()->status);
        $this->assertFalse($user->fresh()->isEnrolled($course->id));
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_web_cart_checkout_flows(): void
    {
        $user = $this->member();
        $both = $this->course('both', 45000);
        Cart::create(['user_id' => $user->id, 'course_id' => $both->id]);

        $this->actingAs($user)->get(route('user.cart'))->assertOk()
            ->assertSee('Rp 45.000')->assertSee('Bayar QRIS')->assertSee('Subscribe YouTube');

        $res = $this->actingAs($user)->post(route('user.checkout.store'), ['method' => 'qris']);
        $order = Order::where('user_id', $user->id)->latest('id')->first();
        $payment = $order->payments()->first();
        $res->assertRedirect(route('user.payments.show', $payment));
        $this->assertSame('qris', $order->payment_method);

        $this->actingAs($user)->get(route('user.checkout.show', $order))->assertOk()
            ->assertSee('Lanjutkan Bayar')->assertDontSee('Submit Bukti Subscribe');
        $this->actingAs($user)->get(route('user.payments.show', $payment))->assertOk()->assertSee('Detail order');

        $this->actingAs($user)->post(route('user.checkout.cancel', $order))->assertRedirect(route('user.cart'));
        $this->assertSame('cancelled', $order->fresh()->status);

        // Keranjang berisi kursus YouTube -> alur lama.
        Cart::where('user_id', $user->id)->delete();
        $yt = $this->course('youtube');
        Cart::create(['user_id' => $user->id, 'course_id' => $yt->id]);
        $this->actingAs($user)->post(route('user.checkout.store'))->assertRedirect();
        $ytOrder = Order::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame('youtube', $ytOrder->payment_method);
        $this->actingAs($user)->get(route('user.checkout.show', $ytOrder))->assertOk()->assertSee('Submit Bukti Subscribe');

        // Gratis -> langsung masuk Kursus Saya.
        $free = $this->course('free');
        Cart::create(['user_id' => $user->id, 'course_id' => $free->id]);
        $this->actingAs($user)->post(route('user.checkout.store'))->assertRedirect(route('user.my-courses'));
        $this->assertTrue($user->fresh()->isEnrolled($free->id));
    }

    public function test_course_page_shows_price(): void
    {
        $course = $this->course('qris', 75000);

        $this->get(url('/courses/' . $course->slug))->assertOk()->assertSee('Rp 75.000')->assertSee('Bayar sekali dengan QRIS');
    }

    public function test_admin_course_form_access_and_price(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)->get(route('admin.courses.create'))->assertOk()->assertSee('Akses &amp; Harga', false);

        $this->actingAs($admin)->post(route('admin.courses.store'), [
            'title' => 'W42 Admin Murah', 'status' => 'draft', 'access_method' => 'qris', 'price' => 500,
        ])->assertSessionHasErrors('price');

        $this->actingAs($admin)->post(route('admin.courses.store'), [
            'title' => 'W42 Admin Premium', 'status' => 'draft', 'access_method' => 'qris', 'price' => 99000, 'certificate' => '1',
        ])->assertRedirect(route('admin.courses.index'));

        $course = Course::where('title', 'W42 Admin Premium')->latest('id')->first();
        $this->assertSame('qris', $course->access_method);
        $this->assertSame(99000, $course->price);
        $this->assertFalse($course->require_youtube_subscribe);
        $this->assertTrue($course->certificate);

        $this->actingAs($admin)->get(route('admin.courses.edit', $course))->assertOk()->assertSee('value="99000"', false);

        // Checkbox tidak dicentang = false; cara akses YouTube -> harga 0.
        $this->actingAs($admin)->put(route('admin.courses.update', $course), [
            'title' => 'W42 Admin Premium', 'status' => 'draft', 'access_method' => 'youtube', 'price' => 99000,
        ])->assertRedirect(route('admin.courses.index'));
        $course->refresh();
        $this->assertFalse($course->certificate);
        $this->assertSame(0, $course->price);
        $this->assertTrue($course->require_youtube_subscribe);
    }
}