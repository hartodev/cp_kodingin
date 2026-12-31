<?php

namespace App\Console\Commands;

use App\Models\PpobProduct;
use App\Services\Ppob\DigiflazzClient;
use App\Services\Ppob\PpobCatalogSync;
use App\Services\Ppob\PpobException;
use App\Services\Ppob\PpobPricing;
use Illuminate\Console\Command;

/**
 * php artisan rinova:ppob             ringkasan (baca-saja, tanpa menghubungi Digiflazz)
 * php artisan rinova:ppob --balance   cek saldo Digiflazz (sekaligus uji kunci)
 * php artisan rinova:ppob --sync      sinkron daftar harga prabayar
 * php artisan rinova:ppob --reprice   hitung ulang harga jual dari margin
 * php artisan rinova:ppob --process   kirim transaksi yang sudah dibayar + cek yang masih diproses
 * Kunci tidak pernah dicetak.
 */
class RinovaPpobCommand extends Command
{
    protected $signature = 'rinova:ppob {--balance : Cek saldo Digiflazz} {--sync : Sinkron daftar harga} {--force : Abaikan jeda sinkron} {--reprice : Hitung ulang harga jual} {--process : Kirim / cek transaksi PPOB}';

    protected $description = 'Status Rinova Pay (produk PPOB Digiflazz)';

    public function handle(DigiflazzClient $client): int
    {
        $this->line('Digiflazz mode    : ' . $client->modeLabel());
        $this->line('Username / key    : ' . ($client->configured() ? 'terisi' : 'KOSONG'));
        $this->line('Webhook secret    : ' . (trim((string) config('services.digiflazz.webhook_secret')) !== '' ? 'terisi' : 'kosong (belum wajib)'));
        $this->line('Produk            : ' . PpobProduct::count() . ' total, ' . PpobProduct::sellable()->count() . ' siap dijual');
        $this->line('Transaksi         : ' . \App\Models\PpobTransaction::whereIn('status', ['paid', 'processing'])->count() . ' diproses, '
            . \App\Models\PpobTransaction::where('refund_status', 'needed')->count() . ' perlu refund');
        $this->line('Webhook URL       : ' . route('api.v1.ppob.digiflazz.webhook'));
        $rules = PpobPricing::rules();
        $this->line('Margin umum       : ' . $rules['default']['type'] . ' ' . $rules['default']['value'] . ', kategori diatur: ' . count($rules['categories']));

        $code = self::SUCCESS;

        if ($this->option('balance')) {
            try {
                $this->line('Saldo             : Rp ' . number_format($client->balance(), 0, ',', '.'));
            } catch (PpobException $e) {
                $this->line('Saldo             : GAGAL - ' . $e->getMessage());
                $code = self::FAILURE;
            }
        }

        if ($this->option('sync')) {
            try {
                $s = app(PpobCatalogSync::class)->run((bool) $this->option('force'));
                $this->line("Sinkron           : {$s['total']} produk, {$s['added']} baru, {$s['missing']} hilang, {$s['repriced']} harga berubah");
            } catch (PpobException $e) {
                $this->line('Sinkron           : GAGAL - ' . $e->getMessage());
                $code = self::FAILURE;
            }
        }

        if ($this->option('process')) {
            $r = app(\App\Services\Ppob\PpobService::class)->processPending();
            $this->line("Transaksi         : {$r['sent']} dikirim, {$r['checked']} dicek");
        }

        if ($this->option('reprice')) {
            $this->line('Harga dihitung    : ' . PpobPricing::recalculate() . ' berubah');
        }

        return $code;
    }
}