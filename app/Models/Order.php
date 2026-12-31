<?php

namespace App\Models;

use App\Models\Concerns\CastsFromMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Order extends Model
{
    use HasFactory, CastsFromMethod;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'total'       => 'integer',
        ];
    }

    // -- Relasi ke user --------------------------------------------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -- Item kursus dalam order ini -------------------------------
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // -- Verifikasi YouTube untuk order ini ------------------------
    public function youtubeVerification(): HasOne
    {
        return $this->hasOne(YoutubeVerification::class);
    }

    // -- Enrollments yang lahir dari order ini ---------------------
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    // -- Pembayaran QRIS untuk order ini (W4.2) --------------------
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable')->latest('id');
    }

    /** Pembayaran QRIS yang masih bisa dibayar (pending dan belum lewat batas waktu). */
    public function activePayment(): ?Payment
    {
        return $this->payments()
            ->where('status', Payment::PENDING)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    public function isQris(): bool
    {
        return $this->payment_method === 'qris';
    }

    // -- Scope: menunggu verifikasi --------------------------------
    public function scopeWaitingVerification($query)
    {
        return $query->where('status', 'waiting_verification');
    }

    // -- Scope: sudah verified -------------------------------------
    public function scopeVerified($query)
    {
        return $query->where('status', 'verified');
    }

    // -- Helper: cek apakah order ini sudah verified ---------------
    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    /**
     * Nomor invoice berikutnya untuk HARI INI: INV-20261209-0001, -0002, dst.
     * Hanya nomor berakhiran angka yang dihitung (data seeder berakhiran huruf diabaikan).
     * Bentrok saat checkout bersamaan ditangani App\Support\UniqueRetry di CheckoutController.
     */
    public static function generateInvoiceId(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';

        $last = static::query()
            ->where('invoice_id', 'like', $prefix . '%')
            ->pluck('invoice_id')
            ->map(fn($id) => substr($id, strlen($prefix)))
            ->filter(fn($suffix) => ctype_digit($suffix))
            ->map(fn($suffix) => (int) $suffix)
            ->max() ?? 0;

        return $prefix . str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }
}