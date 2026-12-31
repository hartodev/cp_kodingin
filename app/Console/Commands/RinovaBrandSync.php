<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\User;
use App\Services\BrandSyncService;
use Illuminate\Console\Command;

class RinovaBrandSync extends Command
{
    protected $signature = 'rinova:brand-sync
        {app=kodingin : Key aplikasi Dynamic Platform}
        {--plan : Hanya tampilkan rencana, tidak menyimpan}
        {--no-freeze : Biarkan warna tema sebagai draft}
        {--publish : Langsung publikasikan setelah sinkron}';

    protected $description = 'Sinkron nama, logo, favicon, dan warna dari Pengaturan ke aplikasi Dynamic Platform.';

    public function handle(BrandSyncService $service): int
    {
        $application = Application::query()->where('key', (string) $this->argument('app'))->first();
        if (! $application) {
            $this->error('Aplikasi tidak ditemukan. Key yang ada: ' . (Application::query()->pluck('key')->implode(', ') ?: '-'));

            return self::FAILURE;
        }

        $plan = $service->plan($application);
        $this->line('Brand      : ' . $plan['brand']['name'] . '  warna ' . $plan['brand']['colors']['primary'] . ' / ' . $plan['brand']['colors']['secondary']);
        $this->line('Logo       : ' . ($plan['logo'] ?? '-'));
        $this->line('Favicon    : ' . ($plan['favicon'] ?? '-'));
        $this->line('Identitas  : ' . ($plan['identity']['changed'] ? 'berubah' : 'sudah sama'));
        foreach ($plan['themes'] as $platform => $t) {
            $this->line("Tema {$platform}: " . ($t['theme'] ? ($t['changed'] ? 'akan dibuat draft baru' : 'sudah sama') : 'tidak ada'));
        }
        foreach ($plan['warnings'] as $w) {
            $this->warn('  ' . $w);
        }

        if ($this->option('plan')) {
            return self::SUCCESS;
        }

        $adminId = User::role('superadmin')->orderBy('id')->value('id');
        $result = $service->sync($application, [
            'freeze' => ! $this->option('no-freeze'),
            'publish' => (bool) $this->option('publish'),
        ], $adminId ? (int) $adminId : null);

        foreach ($result['changes'] as $c) {
            $this->info('  ' . $c);
        }
        if ($result['changes'] === []) {
            $this->info('Tidak ada perubahan.');
        }
        foreach ($result['warnings'] as $w) {
            $this->warn('  ' . $w);
        }

        return self::SUCCESS;
    }
}