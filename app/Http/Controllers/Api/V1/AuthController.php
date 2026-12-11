<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\ForgotPasswordRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\ResetPasswordRequest;
use App\Models\User;
use App\Support\UserPresenter;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

/**
 * Akun berbasis token (Laravel Sanctum) untuk aplikasi Flutter dan klien API lain.
 *
 *   POST /api/v1/auth/login            {email, password, device_name?}
 *   POST /api/v1/auth/register         {name, email, password, password_confirmation, device_name?}
 *   POST /api/v1/auth/forgot-password  {email}
 *   POST /api/v1/auth/reset-password   {token, email, password, password_confirmation}
 *   GET  /api/v1/auth/me
 *   POST /api/v1/auth/logout           (token ini saja)
 *   POST /api/v1/auth/logout-all       (semua perangkat)
 */
class AuthController extends ApiController
{
    /** Hash palsu agar waktu respons sama baik email ada maupun tidak (mencegah penebakan email). */
    private const DUMMY_HASH = '$2y$10$GeyxLH4A0PvkaLYRHJu6LegcX9yUx5S7jV7JGRBbqncCEEfKe0c1a';

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::query()->where('email', trim($data['email']))->first();

        $passwordOk = Hash::check($data['password'], $user?->password ?? self::DUMMY_HASH);

        if ($user === null || ! $passwordOk) {
            return $this->fail('Email atau password salah.', 401);
        }

        if (! in_array($user->role, ['admin', 'user'], true)) {
            return $this->fail('Akun ini tidak dapat login melalui API.', 403);
        }

        return $this->ok($this->tokenPayload($user, $data['device_name'] ?? null), 'Login berhasil.');
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'user',
        ]);

        event(new Registered($user));

        return $this->created(
            $this->tokenPayload($user, $data['device_name'] ?? null),
            'Akun berhasil dibuat. Selamat datang, ' . $user->name . '!'
        );
    }

    /**
     * Kirim email berisi link reset password (link membuka halaman web reset password).
     * Balasan selalu sama, baik email terdaftar maupun tidak, agar email tidak bisa ditebak.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            $status = Password::sendResetLink(['email' => $request->validated('email')]);
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email reset password: ' . $e->getMessage());

            return $this->fail('Email reset password belum bisa dikirim. Coba lagi nanti.', 503);
        }

        if ($status === Password::RESET_THROTTLED) {
            return $this->fail('Permintaan terlalu sering. Tunggu sebentar lalu coba lagi.', 429);
        }

        return $this->ok(null, 'Jika email terdaftar, link reset password sudah dikirim. Cek inbox atau folder spam.');
    }

    /** Reset password memakai token dari email (untuk aplikasi yang menangani link sendiri). */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->validated(),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Password baru: semua sesi aplikasi lama dikeluarkan.
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        return match ($status) {
            Password::PASSWORD_RESET => $this->ok(null, 'Password berhasil direset. Silakan masuk dengan password baru.'),
            Password::INVALID_TOKEN  => $this->fail('Link reset sudah tidak berlaku. Minta link baru.', 422),
            Password::INVALID_USER   => $this->fail('Email tidak cocok dengan link reset.', 422),
            default                  => $this->fail('Password belum bisa direset. Coba lagi.', 422),
        };
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok(UserPresenter::make($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $this->ok(null, 'Berhasil keluar.');
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $count = $request->user()->tokens()->delete();

        return $this->ok(['revoked' => $count], 'Berhasil keluar dari semua perangkat.');
    }

    /** @return array<string,mixed> */
    private function tokenPayload(User $user, ?string $deviceName): array
    {
        // Token admin membawa kemampuan "admin"; token pengguna biasa hanya "user".
        $abilities = [$user->role === 'admin' ? 'admin' : 'user'];
        $token     = $user->createToken($deviceName ?: 'mobile', $abilities);
        $minutes   = (int) config('sanctum.expiration');

        return [
            'token'      => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities'  => $abilities,
            'expires_at' => $minutes > 0 ? now()->addMinutes($minutes)->toIso8601String() : null,
            'user'       => UserPresenter::make($user),
        ];
    }
}