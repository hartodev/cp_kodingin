<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Support\Rinova;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pengaturan website (W1.3).
 * Semua isian disimpan di tabel settings (key-value). Kredensial SMTP TIDAK
 * disimpan di database: tetap di .env server, halaman ini hanya menampilkan
 * ringkasannya dan bisa mengirim email tes.
 */
class SettingController extends Controller
{
    /** Isian teks biasa: key => aturan validasi. */
    public const TEXT_FIELDS = [
        'site_name'            => 'required|string|max:100',
        'site_tagline'         => 'nullable|string|max:150',
        'site_description'     => 'nullable|string|max:500',
        'site_email'           => 'required|email|max:150',
        'site_phone'           => 'nullable|string|max:20',
        'site_whatsapp'        => 'nullable|string|max:20',
        'site_address'         => 'nullable|string|max:255',
        'brand_primary_color'   => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        'brand_secondary_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        'youtube_channel_name' => 'nullable|string|max:100',
        'youtube_channel_url'  => 'nullable|url|max:255',
        'youtube_channel_id'   => 'nullable|string|max:100',
        'meta_title'           => 'nullable|string|max:255',
        'meta_description'     => 'nullable|string|max:255',
        'meta_keywords'        => 'nullable|string|max:255',
        'google_analytics_id'  => 'nullable|string|max:50',
        'footer_copyright'     => 'nullable|string|max:255',
        'footer_description'   => 'nullable|string|max:500',
        // Halaman legal (W3.1). Kosong = memakai teks bawaan.
        'page_terms'           => 'nullable|string|max:30000',
        'page_privacy'         => 'nullable|string|max:30000',
        'page_delete_account'  => 'nullable|string|max:30000',
    ];

    /** Isian halaman legal: tanggal berlaku diperbarui otomatis saat isinya berubah. */
    public const LEGAL_FIELDS = ['page_terms', 'page_privacy', 'page_delete_account'];

    public function index()
    {
        return view('admin.settings.index', [
            'settings' => Setting::allValues(),
            'lines' => Rinova::lines(),
            'lineDefaults' => (array) config('rinova.lines', []),
            'mail' => $this->mailSummary(),
        ]);
    }

    public function update(Request $request)
    {
        $lineKeys = array_keys((array) config('rinova.lines', []));

        $rules = self::TEXT_FIELDS + [
            'site_logo'      => 'nullable|file|mimes:png,jpg,jpeg,svg,webp|max:1024',
            'site_favicon'   => 'nullable|file|mimes:png,ico|max:512',
            'remove_logo'    => 'nullable|boolean',
            'remove_favicon' => 'nullable|boolean',
            'lines'          => 'nullable|array',
            'line_name'      => 'nullable|array',
            'line_name.*'    => 'nullable|string|max:60',
            'line_tagline'   => 'nullable|array',
            'line_tagline.*' => 'nullable|string|max:150',
        ];

        $data = $request->validate($rules, [], [
            'site_name' => 'nama website',
            'site_email' => 'email website',
            'brand_primary_color' => 'warna utama',
            'brand_secondary_color' => 'warna kedua',
            'site_logo' => 'logo',
            'site_favicon' => 'favicon',
        ]);

        // Teks
        foreach (array_keys(self::TEXT_FIELDS) as $key) {
            if ($request->has($key)) {
                $value = $data[$key] ?? null;
                $value = is_string($value) ? trim($value) : $value;
                if (in_array($key, self::LEGAL_FIELDS, true) && (string) $value !== (string) Setting::get($key, '')) {
                    Setting::set($key . '_updated', $value ? Rinova::wib(now(), 'd F Y') : null);
                }
                Setting::set($key, $value);
            }
        }

        // Logo dan favicon
        $this->storeFile($request, 'site_logo', 'remove_logo');
        $this->storeFile($request, 'site_favicon', 'remove_favicon');

        // Lini (hanya kalau form lini ikut dikirim)
        if ($request->boolean('lines_submitted')) {
            $enabled = array_keys(array_filter((array) $request->input('lines', [])));
            foreach ($lineKeys as $key) {
                Rinova::setLineEnabled($key, in_array($key, $enabled, true));
                Setting::set("line_{$key}_name", trim((string) ($data['line_name'][$key] ?? '')) ?: null);
                Setting::set("line_{$key}_tagline", trim((string) ($data['line_tagline'][$key] ?? '')) ?: null);
            }
        }

        $tab = preg_replace('/[^a-z]/', '', (string) $request->input('active_tab', ''));

        return redirect()->to(route('admin.settings.index') . ($tab ? '#' . $tab : ''))
            ->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function testMail(Request $request)
    {
        $data = $request->validate(['test_email' => 'required|email|max:150']);
        $to = $data['test_email'];
        $brand = Rinova::brand('name', 'RINOVA');

        try {
            Mail::raw(
                "Halo,\n\nIni email tes dari panel admin {$brand}.\n"
                . 'Dikirim ' . Rinova::wib(now(), 'd M Y H:i') . " WIB oleh {$request->user()->name}.\n\n"
                . "Kalau email ini sampai, pengaturan SMTP server sudah benar dan fitur lupa password bisa dipakai.\n",
                function ($message) use ($to, $brand) {
                    $message->to($to)->subject("[{$brand}] Tes email SMTP");
                }
            );
        } catch (Throwable $e) {
            $reason = Str::limit(preg_replace('/\s+/', ' ', $e->getMessage()), 220);
            ActivityLog::record('settings.test_mail', "Tes email ke {$to} gagal", null, ['error' => $reason], $request->user(), 500);

            return redirect()->to(route('admin.settings.index') . '#email')
                ->withInput()
                ->with('error', 'Email tes gagal dikirim: ' . $reason);
        }

        ActivityLog::record('settings.test_mail', "Tes email ke {$to} berhasil", null, [], $request->user(), 200);

        return redirect()->to(route('admin.settings.index') . '#email')
            ->with('success', "Email tes dikirim ke {$to}. Cek kotak masuk (dan folder spam).");
    }

    private function storeFile(Request $request, string $key, string $removeFlag): void
    {
        $old = Setting::get($key);

        if ($request->hasFile($key)) {
            $path = $request->file($key)->store('settings', 'public');
            Setting::set($key, $path);
            $this->deleteOld($old, $path);

            return;
        }

        if ($request->boolean($removeFlag) && $old) {
            Setting::set($key, null);
            $this->deleteOld($old, null);
        }
    }

    private function deleteOld(?string $old, ?string $new): void
    {
        if ($old && $old !== $new && str_starts_with($old, 'settings/')) {
            try {
                Storage::disk('public')->delete($old);
            } catch (Throwable) {
                // abaikan
            }
        }
    }

    /** Ringkasan konfigurasi email dari .env (tanpa password). */
    private function mailSummary(): array
    {
        $default = (string) config('mail.default');
        $smtp = (array) config('mail.mailers.smtp', []);

        return [
            'mailer' => $default,
            'host' => $default === 'smtp' ? ($smtp['host'] ?? '-') : '-',
            'port' => $default === 'smtp' ? ($smtp['port'] ?? '-') : '-',
            'encryption' => $default === 'smtp' ? ($smtp['encryption'] ?: 'tidak ada') : '-',
            'username_set' => ! empty($smtp['username']),
            'password_set' => ! empty($smtp['password']),
            'from_address' => (string) config('mail.from.address'),
            'from_name' => (string) config('mail.from.name'),
        ];
    }
}