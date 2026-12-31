<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;
    use \App\Models\Concerns\CastsFromMethod;

    /** Cara mendapat akses kursus (W4.2). */
    public const ACCESS_FREE = 'free';
    public const ACCESS_YOUTUBE = 'youtube';
    public const ACCESS_QRIS = 'qris';
    public const ACCESS_BOTH = 'both';

    public const ACCESS_LABELS = [
        self::ACCESS_FREE    => 'Gratis langsung',
        self::ACCESS_YOUTUBE => 'Subscribe YouTube',
        self::ACCESS_QRIS    => 'Bayar QRIS',
        self::ACCESS_BOTH    => 'Subscribe YouTube atau bayar QRIS',
    ];

    protected $guarded = [];

    protected static function booted(): void
    {
        // Kolom lama require_youtube_subscribe tetap diisi agar API / aplikasi lama tetap benar.
        static::saving(function (Course $course) {
            $method = array_key_exists((string) $course->access_method, self::ACCESS_LABELS) ? $course->access_method : null;

            // Kode lama yang hanya mengubah require_youtube_subscribe tetap dihormati.
            $legacy = $course->getAttribute('require_youtube_subscribe') !== null
                && $course->isDirty('require_youtube_subscribe')
                && ($method === null || ! $course->isDirty('access_method'));
            if ($legacy) {
                $req = (bool) $course->require_youtube_subscribe;
                $method = match (true) {
                    $req && $method === self::ACCESS_QRIS   => self::ACCESS_BOTH,
                    $req && $method === self::ACCESS_BOTH   => self::ACCESS_BOTH,
                    $req                                    => self::ACCESS_YOUTUBE,
                    $method === self::ACCESS_BOTH           => self::ACCESS_QRIS,
                    $method === self::ACCESS_QRIS           => self::ACCESS_QRIS,
                    default                                 => self::ACCESS_FREE,
                };
            }

            $method ??= self::ACCESS_YOUTUBE;
            $course->access_method = $method;
            $course->require_youtube_subscribe = in_array($method, [self::ACCESS_YOUTUBE, self::ACCESS_BOTH], true);
            $course->price = max(0, (int) $course->price);
        });
    }

    protected function casts(): array
    {
        return [
            'certificate'               => 'boolean',
            'qna'                       => 'boolean',
            'require_youtube_subscribe' => 'boolean',
            'price'                     => 'integer',
        ];
    }

    // -- Relasi ke owner (user yang buat kursus) --------------------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // -- Relasi ke kategori -----------------------------------------
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class);
    }

    // -- Relasi ke level --------------------------------------------
    public function level(): BelongsTo
    {
        return $this->belongsTo(CourseLevel::class, 'course_level_id');
    }

    // -- Chapters / bab --------------------------------------------
    public function chapters(): HasMany
    {
        return $this->hasMany(CourseChapter::class)->orderBy('order');
    }

    // -- Semua lessons (melewati chapters) -------------------------
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(CourseLesson::class, CourseChapter::class, 'course_id', 'chapter_id')
                    ->orderBy('order');
    }

    // -- Enrollments -----------------------------------------------
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    // -- Reviews ---------------------------------------------------
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', true);
    }

    // -- Wishlist --------------------------------------------------
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    // -- Cart ------------------------------------------------------
    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    // -- Tags (many-to-many) ---------------------------------------
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'course_tags');
    }

    // -- Sertifikat ------------------------------------------------
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    // -- Thread diskusi --------------------------------------------
    public function discussionThreads(): HasMany
    {
        return $this->hasMany(DiscussionThread::class);
    }

    // -- Progress belajar ------------------------------------------
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    // -- Scope: hanya kursus aktif ---------------------------------
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // -- Akses dan harga (W4.2) -----------------------------------
    public function accessMethod(): string
    {
        return $this->access_method ?: ($this->require_youtube_subscribe ? self::ACCESS_YOUTUBE : self::ACCESS_FREE);
    }

    public function isFree(): bool
    {
        return $this->accessMethod() === self::ACCESS_FREE;
    }

    public function acceptsYoutube(): bool
    {
        return in_array($this->accessMethod(), [self::ACCESS_YOUTUBE, self::ACCESS_BOTH], true);
    }

    public function acceptsQris(): bool
    {
        return in_array($this->accessMethod(), [self::ACCESS_QRIS, self::ACCESS_BOTH], true) && (int) $this->price > 0;
    }

    public function accessLabel(): string
    {
        return self::ACCESS_LABELS[$this->accessMethod()] ?? $this->accessMethod();
    }

    /** Teks harga untuk kartu / tombol: "GRATIS" atau "Rp 50.000". */
    public function priceLabel(): string
    {
        return $this->acceptsQris() ? \App\Support\Money::format((int) $this->price) : 'GRATIS';
    }

    // -- Helper: rata-rata rating ----------------------------------
    public function getAverageRatingAttribute(): float
    {
        return round($this->reviews()->avg('rating') ?? 0, 1);
    }

    // -- Helper: jumlah student ------------------------------------
    public function getStudentCountAttribute(): int
    {
        return $this->enrollments()->where('have_access', true)->count();
    }

    // -- Helper: total lesson --------------------------------------
    public function getLessonCountAttribute(): int
    {
        return $this->lessons()->count();
    }
}