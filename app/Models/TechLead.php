<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Permintaan konsultasi Rinova Tech (W6.1). */
class TechLead extends Model
{
    public const SERVICES = [
        'web'        => 'Website / aplikasi web',
        'mobile'     => 'Aplikasi mobile (Android / iOS)',
        'web_mobile' => 'Web + mobile',
        'system'     => 'Sistem informasi / dashboard',
        'other'      => 'Lainnya',
    ];

    public const BUDGETS = [
        'lt5'    => 'Di bawah Rp 5 juta',
        '5_15'   => 'Rp 5 - 15 juta',
        '15_50'  => 'Rp 15 - 50 juta',
        'gt50'   => 'Di atas Rp 50 juta',
        'unsure' => 'Belum tahu',
    ];

    public const TIMELINES = [
        'asap'   => 'Secepatnya (< 1 bulan)',
        '1_3'    => '1 - 3 bulan',
        'gt3'    => 'Lebih dari 3 bulan',
        'flex'   => 'Fleksibel',
    ];

    public const STATUSES = [
        'new'       => 'Baru',
        'contacted' => 'Sudah dihubungi',
        'quoted'    => 'Diberi penawaran',
        'won'       => 'Deal',
        'lost'      => 'Batal',
    ];

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(TechQuotation::class)->latest('id');
    }

    public function serviceLabel(): string
    {
        return self::SERVICES[$this->service] ?? (string) $this->service;
    }

    public function budgetLabel(): string
    {
        return self::BUDGETS[$this->budget] ?? '-';
    }

    public function timelineLabel(): string
    {
        return self::TIMELINES[$this->timeline] ?? '-';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'won'  => 'verified',
            'lost' => 'inactive',
            default => 'pending',
        };
    }

    /** Link WhatsApp ke calon klien (format 62...). */
    public function whatsappUrl(?string $text = null): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits . ($text ? '?text=' . rawurlencode($text) : '');
    }
}