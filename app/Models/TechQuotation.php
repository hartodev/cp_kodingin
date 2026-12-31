<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Penawaran Rinova Tech (W6.1). */
class TechQuotation extends Model
{
    public const STATUSES = [
        'draft'    => 'Draft',
        'sent'     => 'Terkirim',
        'accepted' => 'Disetujui',
        'rejected' => 'Ditolak',
        'expired'  => 'Kedaluwarsa',
    ];

    protected $guarded = [];

    protected $casts = [
        'subtotal'     => 'integer',
        'discount'     => 'integer',
        'tax_percent'  => 'integer',
        'tax'          => 'integer',
        'total'        => 'integer',
        'dp_percent'   => 'integer',
        'valid_until'  => 'date',
        'sent_at'      => 'datetime',
        'responded_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(TechLead::class, 'tech_lead_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(TechQuotationItem::class)->orderBy('sort')->orderBy('id');
    }

    /** Status dengan memperhitungkan masa berlaku (penawaran terkirim yang lewat tanggal = kedaluwarsa). */
    public function effectiveStatus(): string
    {
        if ($this->status === 'sent' && $this->isPastValidity()) {
            return 'expired';
        }

        return (string) $this->status;
    }

    public function isPastValidity(): bool
    {
        if ($this->valid_until === null) {
            return false;
        }

        // Dibandingkan per tanggal WIB: berlaku sampai akhir hari valid_until.
        return \App\Support\Rinova::localTime(now())->format('Y-m-d') > $this->valid_until->format('Y-m-d');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->effectiveStatus()] ?? $this->effectiveStatus();
    }

    public function statusClass(): string
    {
        return match ($this->effectiveStatus()) {
            'accepted' => 'verified',
            'rejected', 'expired' => 'inactive',
            default => 'pending',
        };
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'sent'], true);
    }

    public function canRespond(): bool
    {
        return $this->effectiveStatus() === 'sent';
    }

    public function dpAmount(): int
    {
        return (int) round($this->total * $this->dp_percent / 100);
    }

    public function publicUrl(): string
    {
        return route('tech.quotation', $this->public_token);
    }
}