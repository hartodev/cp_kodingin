<?php

namespace App\Providers;

use App\Models\Contact;
use App\Models\YoutubeVerification;
use App\Support\AdminBadges;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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

        // Angka di sidebar admin langsung diperbarui saat data berubah (W1.1).
        foreach ([YoutubeVerification::class, Contact::class] as $model) {
            $model::saved(fn () => AdminBadges::flush());
            $model::deleted(fn () => AdminBadges::flush());
        }
    }
}