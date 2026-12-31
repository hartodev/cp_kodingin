<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;
use App\Support\RinovaRoles;
use Throwable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasRoles;
    use \App\Models\Concerns\CastsFromMethod;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'is_youtube_verified' => 'boolean',
            'password'            => 'hashed',
        ];
    }

    // -- Helper role --
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    /**
     * Catatan W0.3: kolom users.role sekarang berarti JENIS AKUN:
     *   'admin' = staf back-office (superadmin, admin, keuangan)
     *   'user'  = pengguna layanan (member, klien, agen, seller, instruktur)
     * Peran rinci memakai spatie/laravel-permission: hasRole('superadmin'), can('keuangan.lihat').
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    public function isStaff(): bool
    {
        return $this->role === 'admin';
    }

    protected static function booted(): void
    {
        // Akun baru otomatis mendapat peran bawaan (member untuk user, admin/superadmin untuk staf).
        static::created(function (User $user) {
            try {
                RinovaRoles::assignDefault($user);
            } catch (Throwable) {
                // Tabel peran belum ada (instalasi baru sebelum migrate): abaikan.
            }
        });
    }

    // -- Courses yang dibuat owner --
    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    // -- Enrollments (kursus yang diakses user) --
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    // -- Orders / Checkout --
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // -- Verifikasi YouTube --
    public function youtubeVerifications()
    {
        return $this->hasMany(YoutubeVerification::class);
    }

    // -- Reviews --
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    // -- Wishlist --
    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    // -- Cart --
    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    // -- Progress belajar --
    public function lessonProgress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    // -- Sertifikat --
    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    // -- Notifikasi --
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    // -- Blog yang ditulis --
    public function blogs()
    {
        return $this->hasMany(Blog::class);
    }

    // -- Komentar blog --
    public function blogComments()
    {
        return $this->hasMany(BlogComment::class);
    }

    // -- Portfolio --
    public function portfolios()
    {
        return $this->hasMany(Portfolio::class);
    }

    // -- Thread diskusi --
    public function discussionThreads()
    {
        return $this->hasMany(DiscussionThread::class);
    }

    // -- Balasan diskusi --
    public function discussionReplies()
    {
        return $this->hasMany(DiscussionReply::class);
    }

    // -- Helper: cek apakah sudah enroll kursus tertentu --
    public function isEnrolled(int $courseId): bool
    {
        return $this->enrollments()
            ->where('course_id', $courseId)
            ->where('have_access', true)
            ->exists();
    }

    // -- Helper: cek apakah kursus ada di wishlist --
    public function isWishlisted(int $courseId): bool
    {
        return $this->wishlists()->where('course_id', $courseId)->exists();
    }

    // -- Helper: cek apakah kursus ada di cart --
    public function isInCart(int $courseId): bool
    {
        return $this->carts()->where('course_id', $courseId)->exists();
    }
}