<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\DeleteAccountRequest;
use App\Http\Requests\Api\UpdatePasswordRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Requests\Api\UploadAvatarRequest;
use App\Models\User;
use App\Support\UserPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Profil milik pengguna yang login.
 *
 *   GET    /api/v1/me               profil lengkap
 *   PUT    /api/v1/me               ubah profil (hanya field yang dikirim)
 *   PUT    /api/v1/me/password      ganti password
 *   POST   /api/v1/me/avatar        unggah foto (multipart, field "image")
 *   DELETE /api/v1/me/avatar        kembali ke foto bawaan
 *   DELETE /api/v1/me               hapus akun
 */
class ProfileController extends ApiController
{
    private const DEFAULT_AVATAR = '/default-files/avatar.png';
    private const AVATAR_DIR     = 'avatars';

    public function show(Request $request): JsonResponse
    {
        return $this->ok(UserPresenter::make($request->user()));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $emailChanged = array_key_exists('email', $data) && $data['email'] !== strtolower((string) $user->email);

        if ($emailChanged && ! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
            return $this->fail('Password saat ini tidak sesuai.', 422, [
                'errors' => ['current_password' => ['Password saat ini tidak sesuai.']],
            ]);
        }

        unset($data['current_password']);

        if ($emailChanged) {
            $data['email_verified_at'] = null;
        }

        $user->fill($data)->save();

        return $this->ok(UserPresenter::make($user->fresh()), 'Profil berhasil diperbarui.');
    }

    public function password(UpdatePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        if (! Hash::check($data['current_password'], $user->password)) {
            return $this->fail('Password saat ini tidak sesuai.', 422, [
                'errors' => ['current_password' => ['Password saat ini tidak sesuai.']],
            ]);
        }

        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        // Bawaan: perangkat lain dikeluarkan, perangkat ini tetap masuk.
        $revoked = 0;

        if ($request->boolean('logout_others', true)) {
            $current = $user->currentAccessToken();
            $query   = $user->tokens();

            if ($current instanceof PersonalAccessToken) {
                $query->where('id', '!=', $current->id);
            }

            $revoked = $query->delete();
        }

        return $this->ok(['revoked' => $revoked], 'Password berhasil diubah.');
    }

    public function uploadAvatar(UploadAvatarRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $old  = $user->image;

        $path = $request->file('image')->store(self::AVATAR_DIR, 'public');

        if ($path === false) {
            return $this->fail('Foto gagal disimpan. Coba lagi.', 500);
        }

        $user->forceFill(['image' => $path])->save();

        $this->deleteStoredAvatar($old);

        return $this->ok(UserPresenter::make($user->fresh()), 'Foto profil berhasil diperbarui.');
    }

    public function deleteAvatar(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $old  = $user->image;

        $user->forceFill(['image' => self::DEFAULT_AVATAR])->save();

        $this->deleteStoredAvatar($old);

        return $this->ok(UserPresenter::make($user->fresh()), 'Foto profil dihapus.');
    }

    /**
     * Hapus akun: token dicabut, foto dihapus, email dibebaskan agar bisa dipakai daftar lagi,
     * lalu akun di-soft-delete (riwayat order/sertifikat tetap tersimpan untuk admin).
     */
    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role === 'admin') {
            return $this->fail('Akun admin tidak dapat dihapus dari aplikasi.', 403);
        }

        if (! Hash::check($request->validated('password'), $user->password)) {
            return $this->fail('Password tidak sesuai.', 422, [
                'errors' => ['password' => ['Password tidak sesuai.']],
            ]);
        }

        $oldImage = $user->image;

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();

            $user->forceFill([
                'email'          => 'deleted-' . $user->id . '-' . now()->timestamp . '@deleted.invalid',
                'image'          => self::DEFAULT_AVATAR,
                'remember_token' => null,
            ])->save();

            $user->delete();
        });

        $this->deleteStoredAvatar($oldImage);

        return $this->ok(null, 'Akun berhasil dihapus.');
    }

    /** Hanya file di disk public folder avatars/ yang dihapus (foto bawaan tidak pernah dihapus). */
    private function deleteStoredAvatar(?string $path): void
    {
        if ($path === null || ! str_starts_with(ltrim($path, '/'), self::AVATAR_DIR . '/')) {
            return;
        }

        Storage::disk('public')->delete(ltrim($path, '/'));
    }
}