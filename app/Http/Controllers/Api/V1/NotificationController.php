<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Notification;
use App\Support\NotificationLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifikasi pengguna (wajib login).
 *
 *   GET    /api/v1/notifications?unread=1&page=
 *   GET    /api/v1/notifications/unread-count
 *   POST   /api/v1/notifications/{id}/read
 *   POST   /api/v1/notifications/read-all
 *   DELETE /api/v1/notifications/{id}
 *   DELETE /api/v1/notifications/read       hapus semua yang sudah dibaca
 *
 * Tiap item membawa "deep_link" (kunci halaman aplikasi) dari NotificationLink.
 */
class NotificationController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'unread'   => ['nullable', 'boolean'],
            'page'     => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ])->validate();

        $userId = (int) $request->user()->id;

        $paginator = Notification::query()
            ->where('user_id', $userId)
            ->when(filter_var($params['unread'] ?? false, FILTER_VALIDATE_BOOLEAN), fn($q) => $q->where('is_read', false))
            ->latest('id')
            ->paginate((int) ($params['per_page'] ?? 20))
            ->withQueryString();

        return $this->ok([
            'current_page' => $paginator->currentPage(),
            'data'         => $paginator->getCollection()->map(fn(Notification $n) => self::present($n))->values(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'unread_count' => $this->unreadCount($userId),
        ]);
    }

    public function count(Request $request): JsonResponse
    {
        return $this->ok(['unread_count' => $this->unreadCount((int) $request->user()->id)]);
    }

    public function read(Request $request, int $notification): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $model  = Notification::query()->where('user_id', $userId)->find($notification);

        if ($model === null) {
            return $this->fail('Notifikasi tidak ditemukan.', 404);
        }

        if (! $model->is_read) {
            $model->update(['is_read' => true]);
        }

        return $this->ok(self::present($model) + ['unread_count' => $this->unreadCount($userId)]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        $updated = Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return $this->ok(
            ['updated' => $updated, 'unread_count' => 0],
            $updated > 0 ? 'Semua notifikasi ditandai sudah dibaca.' : 'Tidak ada notifikasi baru.'
        );
    }

    public function destroy(Request $request, int $notification): JsonResponse
    {
        $userId  = (int) $request->user()->id;
        $deleted = Notification::query()->where('user_id', $userId)->whereKey($notification)->delete();

        if ($deleted === 0) {
            return $this->fail('Notifikasi tidak ditemukan.', 404);
        }

        return $this->ok(['unread_count' => $this->unreadCount($userId)], 'Notifikasi dihapus.');
    }

    public function destroyRead(Request $request): JsonResponse
    {
        $deleted = Notification::query()
            ->where('user_id', $request->user()->id)
            ->where('is_read', true)
            ->delete();

        return $this->ok(['deleted' => $deleted], $deleted > 0 ? 'Notifikasi yang sudah dibaca dihapus.' : 'Tidak ada yang dihapus.');
    }

    private function unreadCount(int $userId): int
    {
        return Notification::query()->where('user_id', $userId)->where('is_read', false)->count();
    }

    public static function present(Notification $notification): array
    {
        return [
            'id'         => (int) $notification->id,
            'title'      => $notification->title,
            'message'    => $notification->message,
            'url'        => $notification->url,
            'deep_link'  => NotificationLink::deepLink($notification->url),
            'is_read'    => (bool) $notification->is_read,
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}