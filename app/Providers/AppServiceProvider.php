<?php

namespace App\Providers;

use App\Models\Contact;
use App\Models\YoutubeVerification;
use App\Support\AdminBadges;
use App\Support\Rinova;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Nama bulan dan "3 menit yang lalu" dalam bahasa Indonesia.
        Carbon::setLocale((string) config('app.locale', 'id'));

        // @wib($tanggal) atau @wib($tanggal, 'd M Y'): tampil dalam WIB, database tetap UTC.
        Blade::directive('wib', function (string $expression) {
            return "<?php echo e(\\App\\Support\\Rinova::wib({$expression})); ?>";
        });

        // @rupiah($jumlah) -> "Rp 1.250.000"
        Blade::directive('rupiah', function (string $expression) {
            return "<?php echo e(\\App\\Support\\Money::format({$expression})); ?>";
        });

        // Brand dari Pengaturan untuk semua view di luar admin (W2.1): $brand.
        View::composer(['frontend.*', 'user.*', 'auth.*', 'partials.*', 'pdf.*', 'vendor.*', 'errors::*', 'errors.*'], function ($view) {
            if (! array_key_exists('brand', $view->getData())) {
                $view->with('brand', Rinova::brandData());
            }
        });

        // Nama pengirim email dan nama di template email Laravel ikut brand (W2.1).
        // Hanya saat melayani request, supaya config:cache tetap menyimpan nilai dari .env.
        if (! $this->app->runningInConsole() || $this->app->runningUnitTests()) {
            try {
                $name = Rinova::brand('name');
                if ($name) {
                    config(['app.name' => $name, 'mail.from.name' => $name]);
                }
            } catch (Throwable) {
                // Tabel settings belum ada: pakai nilai .env.
            }
        }

        // Angka di sidebar admin langsung diperbarui saat data berubah (W1.1).
        foreach ([YoutubeVerification::class, Contact::class, \App\Models\TechLead::class, \App\Models\MarketSeller::class, \App\Models\MarketProduct::class, \App\Models\MarketWithdrawal::class, \App\Models\WalletWithdrawal::class] as $model) {
            $model::saved(fn () => AdminBadges::flush());
            $model::deleted(fn () => AdminBadges::flush());
        }
    }
}