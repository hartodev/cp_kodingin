<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

/**
 * Catatan aktivitas (audit log).
 *
 *   ActivityLog::record('order.refund', 'Refund order INV/2027/01/0003', $order, ['nominal' => 50000]);
 *
 * Aksi admin lewat web dicatat otomatis oleh middleware LogAdminActivity.
 */
class ActivityLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'properties' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public static function record(
        string $action,
        ?string $description = null,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
        ?int $status = null
    ): ?self {
        try {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            $actor = $user ?? Auth::user();

            return static::create([
                'user_id' => $actor?->getKey(),
                'action' => Str::limit($action, 120, ''),
                'description' => $description !== null ? Str::limit($description, 255, '') : null,
                'subject_type' => $subject ? $subject->getMorphClass() : null,
                'subject_id' => $subject?->getKey(),
                'method' => $request?->method(),
                'route' => $request?->route()?->getName(),
                'url' => $request ? Str::limit($request->fullUrl(), 2000, '') : null,
                'status' => $status,
                'ip' => $request?->ip(),
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 255, '') : null,
                'properties' => $properties === [] ? null : $properties,
            ]);
        } catch (Throwable $e) {
            // Audit log tidak boleh menggagalkan aksi utama.
            report($e);

            return null;
        }
    }
}