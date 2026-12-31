<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\LegalText;
use App\Support\Rinova;

/**
 * Halaman legal (W3.1): Syarat & Ketentuan, Kebijakan Privasi, Hapus Akun.
 * Isi bawaan ada di view; kalau admin mengisi Pengaturan > Halaman Legal,
 * teks dari Pengaturan yang dipakai.
 */
class LegalController extends Controller
{
    public function terms()
    {
        return $this->page('terms', 'Syarat & Ketentuan', 'page_terms');
    }

    public function privacy()
    {
        return $this->page('privacy', 'Kebijakan Privasi', 'page_privacy');
    }

    public function deleteAccount()
    {
        return $this->page('delete-account', 'Hapus Akun', 'page_delete_account');
    }

    private function page(string $view, string $title, string $settingKey)
    {
        $custom = trim((string) Setting::get($settingKey, ''));

        return view('frontend.legal.page', [
            'pageKey' => $view,
            'pageTitle' => $title,
            'customHtml' => $custom !== '' ? LegalText::toHtml($custom) : null,
            'updatedAt' => Setting::get($settingKey . '_updated') ?: '1 Januari 2027',
            'contactEmail' => Rinova::brand('email'),
            'whatsapp' => Rinova::whatsappUrl(),
        ]);
    }
}