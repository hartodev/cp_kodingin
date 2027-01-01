<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * php artisan rinova:api-docs  -> tulis docs/API_ENDPOINTS.md dari rute /api/v1 (W9.1).
 * Dipakai sebagai daftar kerja fase Flutter. Dibuat ulang setiap deploy di laptop.
 */
class RinovaApiDocsCommand extends Command
{
    protected $signature = 'rinova:api-docs {--path=docs/API_ENDPOINTS.md : Lokasi file keluaran}';

    protected $description = 'Buat daftar endpoint API RINOVA untuk Flutter';

    private const GROUPS = [
        'auth' => 'Akun dan login', 'site' => 'Info situs dan branding', 'catalog' => 'Katalog Academy',
        'learn' => 'Belajar (kursus saya)', 'shop' => 'Keranjang dan checkout Academy', 'content' => 'Konten (blog, notifikasi)',
        'payments' => 'Pembayaran QRIS', 'ppob' => 'Rinova Pay (PPOB)', 'tech' => 'Rinova Tech',
        'digital' => 'Rinova Digital', 'market' => 'Rinova Market', 'wallet' => 'Saldo (wallet)',
    ];

    public function handle(): int
    {
        $rows = [];
        foreach (RouteFacade::getRoutes() as $route) {
            /** @var Route $route */
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/v1')) {
                continue;
            }
            $methods = array_values(array_diff($route->methods(), ['HEAD']));
            $mw = $route->gatherMiddleware();
            $auth = collect($mw)->contains(fn($m) => is_string($m) && str_starts_with($m, 'auth'));
            $hook = str_contains($uri, 'notify') || str_contains($uri, 'webhook');
            $throttle = collect($mw)->last(fn($m) => is_string($m) && str_starts_with($m, 'throttle:'));
            $segment = explode('/', substr($uri, strlen('api/v1/')))[0] ?: 'site';

            $rows[$segment][] = [
                'method' => implode('|', $methods),
                'uri'    => '/' . $uri,
                'name'   => (string) $route->getName(),
                'akses'  => $hook ? 'webhook (server ke server)' : ($auth ? 'Bearer token' : 'publik'),
                'limit'  => $throttle ? substr($throttle, 9) : '',
            ];
        }

        ksort($rows);
        $total = array_sum(array_map('count', $rows));
        $out = [
            '# RINOVA API v1 - daftar endpoint',
            '',
            'Dibuat otomatis oleh `php artisan rinova:api-docs`. Jangan diedit manual.',
            '',
            '- Base URL produksi: `https://kodinginyuk.my.id/api/v1`',
            '- Login: `POST /api/v1/auth/login` -> token Sanctum. Kirim `Authorization: Bearer <token>` dan `Accept: application/json`.',
            '- Waktu di respons: ISO 8601 UTC. Tampilkan dalam WIB (Asia/Jakarta) di aplikasi.',
            '- Uang: integer rupiah, tanpa desimal.',
            '- Endpoint webhook hanya untuk Midtrans/Digiflazz, tidak dipanggil dari aplikasi.',
            '- Total endpoint: ' . $total,
            '',
        ];

        foreach ($rows as $segment => $list) {
            usort($list, fn($a, $b) => [$a['uri'], $a['method']] <=> [$b['uri'], $b['method']]);
            $out[] = '## ' . (self::GROUPS[$segment] ?? ucfirst($segment)) . ' (`' . $segment . '`)';
            $out[] = '';
            $out[] = '| Metode | Path | Nama rute | Akses | Batas |';
            $out[] = '|---|---|---|---|---|';
            foreach ($list as $r) {
                $out[] = "| {$r['method']} | `{$r['uri']}` | {$r['name']} | {$r['akses']} | {$r['limit']} |";
            }
            $out[] = '';
        }

        $path = base_path((string) $this->option('path'));
        File::ensureDirectoryExists(dirname($path));
        File::put($path, implode("\n", $out));
        $this->info("{$total} endpoint ditulis ke " . $this->option('path'));

        return self::SUCCESS;
    }
}