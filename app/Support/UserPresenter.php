<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu bentuk data user untuk semua endpoint API (login, register, me, profil).
 * Flutter membaca kunci yang sama di mana pun.
 */
final class UserPresenter
{
    /** @return array<string,mixed> */
    public static function make(User $user): array
    {
        return [
            'id'                  => (int) $user->id,
            'name'                => $user->name,
            'email'               => $user->email,
            'role'                => $user->role,
            'headline'            => $user->headline,
            'bio'                 => $user->bio,
            'gender'              => $user->gender,
            'image_url'           => MediaUrl::make($user->image),
            'has_custom_avatar'   => self::hasCustomAvatar($user->image),
            'socials'             => [
                'github'    => $user->github,
                'linkedin'  => $user->linkedin,
                'instagram' => $user->instagram,
                'facebook'  => $user->facebook,
                'x'         => $user->x,
                'website'   => $user->website,
            ],
            'is_youtube_verified' => (bool) $user->is_youtube_verified,
            'email_verified'      => $user->email_verified_at !== null,
            'created_at'          => $user->created_at?->toIso8601String(),
        ];
    }

    /** Avatar bawaan disimpan di /default-files/, avatar unggahan di disk public "avatars/". */
    public static function hasCustomAvatar(?string $image): bool
    {
        return $image !== null && $image !== '' && ! str_contains($image, 'default-files/');
    }
}