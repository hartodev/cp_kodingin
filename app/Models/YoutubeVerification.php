<?php

namespace App\Models;

use App\Models\Concerns\CastsFromMethod;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class YoutubeVerification extends Model
{
    use HasFactory, CastsFromMethod;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'status'      => 'string',
        ];
    }

    // -- Relasi ke user yang mengajukan verifikasi -----------------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -- Relasi ke order -------------------------------------------
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // -- Relasi ke admin yang memverifikasi ------------------------
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // -- Scope: menunggu verifikasi --------------------------------
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    // -- Scope: sudah diapprove ------------------------------------
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    // -- Scope: ditolak --------------------------------------------
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }

    /**
     * Approve verifikasi: order jadi verified, enrollment dibuat, notifikasi dikirim.
     * Semua dalam satu transaksi agar tidak setengah jadi bila ada galat.
     */
    public function approve(int $adminId, ?string $note = null): void
    {
        DB::transaction(function () use ($adminId, $note) {
            $this->update([
                'status'      => 'approved',
                'admin_note'  => $note,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ]);

            $this->order->update([
                'status'      => 'verified',
                'verified_at' => now(),
            ]);

            foreach ($this->order->items as $item) {
                $enrollment = Enrollment::firstOrCreate(
                    ['user_id' => $this->user_id, 'course_id' => $item->course_id],
                    ['order_id' => $this->order_id, 'have_access' => true, 'enrolled_at' => now()]
                );

                // Enrollment lama yang aksesnya dicabut dibuka kembali.
                if (! $enrollment->have_access) {
                    $enrollment->update(['have_access' => true, 'enrolled_at' => now()]);
                }
            }

            Notification::create([
                'user_id' => $this->user_id,
                'title'   => 'Verifikasi Subscribe Disetujui!',
                'message' => 'Selamat! Akses kursus kamu sudah dibuka. Selamat belajar!',
                'url'     => '/dashboard/my-courses',
            ]);
        });
    }

    /**
     * Tolak verifikasi: order jadi failed, notifikasi menuju halaman checkout order.
     */
    public function reject(int $adminId, ?string $note = null): void
    {
        DB::transaction(function () use ($adminId, $note) {
            $this->update([
                'status'      => 'rejected',
                'admin_note'  => $note,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ]);

            $this->order->update(['status' => 'failed']);

            Notification::create([
                'user_id' => $this->user_id,
                'title'   => 'Verifikasi Subscribe Ditolak',
                'message' => $note ?? 'Verifikasi subscribe kamu ditolak. Pastikan kamu sudah subscribe channel YouTube kami.',
                'url'     => '/dashboard/checkout/' . $this->order_id,
            ]);
        });
    }
}