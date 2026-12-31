<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Support\Rinova;
use Illuminate\Console\Command;

class RinovaAudit extends Command
{
    protected $signature = 'rinova:audit
        {--limit=20 : Jumlah catatan terbaru yang ditampilkan}
        {--prune= : Hapus catatan yang lebih tua dari N hari}';

    protected $description = 'Lihat catatan aktivitas admin terbaru, atau hapus catatan lama.';

    public function handle(): int
    {
        if ($days = (int) $this->option('prune')) {
            $deleted = ActivityLog::query()->where('created_at', '<', now()->subDays($days))->delete();
            $this->info("Dihapus {$deleted} catatan yang lebih tua dari {$days} hari.");

            return self::SUCCESS;
        }

        $logs = ActivityLog::query()->with('user:id,name,email')
            ->latest('id')->limit(max(1, (int) $this->option('limit')))->get();

        $this->table(['Waktu (WIB)', 'Oleh', 'Aksi', 'Keterangan', 'Status'], $logs->map(fn (ActivityLog $l) => [
            Rinova::wib($l->created_at, 'd M H:i:s'),
            $l->user?->email ?? ($l->properties['email'] ?? '-'),
            $l->action,
            $l->description ?? '-',
            $l->status ?? '-',
        ])->all());

        $this->line('Total catatan: ' . ActivityLog::query()->count());

        return self::SUCCESS;
    }
}