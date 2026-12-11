<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\MediaUrl;
use App\Support\NotificationLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Endpoint data untuk komponen dinamis (Data Source). Semua kolom dan tabel mengikuti migration proyek.
 * Daftar yang tersedia dicatat di App\Support\DataEndpointRegistry.
 * Kontrak daftar: data = {items: [...], meta: {count}}.
 */
class DataController extends ApiController
{
    // ---------------- publik ----------------

    public function banners(Request $request): JsonResponse
    {
        $limit = $this->limit($request, 10, 20);

        $items = DB::table('banners')
            ->where('status', true)
            ->orderBy('order')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn($row) => [
                'id'          => (int) $row->id,
                'title'       => $row->title,
                'subtitle'    => $row->subtitle,
                'image_url'   => MediaUrl::make($row->image),
                'button_text' => $row->button_text,
                'button_url'  => $row->button_url,
                'order'       => (int) $row->order,
            ])
            ->all();

        return $this->items($items);
    }

    public function courses(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'limit'    => ['nullable', 'integer', 'between:1,50'],
            'q'        => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ])->validate();

        $limit    = (int) ($params['limit'] ?? 10);
        $q        = trim((string) ($params['q'] ?? ''));
        $category = $params['category'] ?? null;

        $items = DB::table('courses as c')
            ->leftJoin('course_categories as cc', 'cc.id', '=', 'c.category_id')
            ->leftJoin('course_levels as cl', 'cl.id', '=', 'c.course_level_id')
            ->whereNull('c.deleted_at')
            ->where('c.status', 'active')
            ->when($q !== '', fn($query) => $query->where('c.title', 'like', '%' . $this->escapeLike($q) . '%'))
            ->when($category !== null, fn($query) => $query->where('cc.slug', $category))
            ->orderByDesc('c.id')
            ->limit($limit)
            ->select(['c.id', 'c.title', 'c.slug', 'c.thumbnail', 'c.duration', 'c.certificate', 'c.created_at', 'cc.name as category', 'cl.name as level'])
            ->get()
            ->map(fn($row) => [
                'id'            => (int) $row->id,
                'title'         => $row->title,
                'slug'          => $row->slug,
                'thumbnail_url' => MediaUrl::make($row->thumbnail),
                'duration'      => $row->duration,
                'category'      => $row->category,
                'level'         => $row->level,
                'certificate'   => (bool) $row->certificate,
                'created_at'    => $this->iso($row->created_at),
            ])
            ->all();

        return $this->items($items);
    }

    public function testimonials(Request $request): JsonResponse
    {
        $limit = $this->limit($request, 10, 50);

        $items = DB::table('testimonials')
            ->where('status', true)
            ->orderBy('order')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn($row) => [
                'id'        => (int) $row->id,
                'name'      => $row->name,
                'title'     => $row->title,
                'image_url' => MediaUrl::make($row->image),
                'review'    => $row->review,
                'rating'    => (int) $row->rating,
            ])
            ->all();

        return $this->items($items);
    }

    public function faqs(Request $request): JsonResponse
    {
        $limit = $this->limit($request, 20, 100);

        $items = DB::table('faqs')
            ->where('status', true)
            ->orderBy('order')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn($row) => [
                'id'       => (int) $row->id,
                'question' => $row->question,
                'answer'   => $row->answer,
            ])
            ->all();

        return $this->items($items);
    }

    // ---------------- butuh login ----------------

    public function mySummary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $item = [
            'enrolled_courses'     => DB::table('enrollments')->where('user_id', $userId)->where('have_access', true)->count(),
            'unread_notifications' => DB::table('notifications')->where('user_id', $userId)->where('is_read', false)->count(),
            'total_orders'         => DB::table('orders')->where('user_id', $userId)->count(),
            'pending_orders'       => DB::table('orders')->where('user_id', $userId)->whereIn('status', ['pending', 'waiting_verification'])->count(),
        ];

        return $this->items([$item]);
    }

    public function myCourses(Request $request): JsonResponse
    {
        $limit  = $this->limit($request, 20, 50);
        $userId = $request->user()->id;

        $items = DB::table('enrollments as e')
            ->join('courses as c', 'c.id', '=', 'e.course_id')
            ->where('e.user_id', $userId)
            ->where('e.have_access', true)
            ->whereNull('c.deleted_at')
            ->orderByDesc('e.id')
            ->limit($limit)
            ->select(['c.id as course_id', 'c.title', 'c.slug', 'c.thumbnail', 'c.duration', 'e.enrolled_at'])
            ->get()
            ->map(fn($row) => [
                'course_id'     => (int) $row->course_id,
                'title'         => $row->title,
                'slug'          => $row->slug,
                'thumbnail_url' => MediaUrl::make($row->thumbnail),
                'duration'      => $row->duration,
                'enrolled_at'   => $this->iso($row->enrolled_at),
            ])
            ->all();

        return $this->items($items);
    }

    public function notifications(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'limit'  => ['nullable', 'integer', 'between:1,50'],
            'unread' => ['nullable', 'in:0,1,true,false'],
        ])->validate();

        $limit      = (int) ($params['limit'] ?? 10);
        $onlyUnread = in_array($params['unread'] ?? '0', ['1', 'true'], true);

        $items = DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->when($onlyUnread, fn($query) => $query->where('is_read', false))
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn($row) => [
                'id'         => (int) $row->id,
                'title'      => $row->title,
                'message'    => $row->message,
                'url'        => $row->url,
                'deep_link'  => NotificationLink::deepLink($row->url),
                'is_read'    => (bool) $row->is_read,
                'created_at' => $this->iso($row->created_at),
            ])
            ->all();

        return $this->items($items);
    }

    // ---------------- kirim data (POST) ----------------

    public function contact(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'string', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $id = DB::table('contacts')->insertGetId([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'subject'    => $data['subject'] ?? null,
            'message'    => $data['message'],
            'is_read'    => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->created(['id' => $id], 'Pesan Anda sudah terkirim. Terima kasih.');
    }

    public function newsletter(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $existing = DB::table('newsletters')->where('email', $data['email'])->first();

        if ($existing === null) {
            DB::table('newsletters')->insertOrIgnore([
                'email'      => $data['email'],
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $this->ok(null, 'Terima kasih, email Anda sudah terdaftar.');
        }

        if (! $existing->is_active) {
            DB::table('newsletters')->where('id', $existing->id)->update(['is_active' => true, 'updated_at' => now()]);

            return $this->ok(null, 'Terima kasih, langganan Anda diaktifkan kembali.');
        }

        return $this->ok(null, 'Email ini sudah terdaftar.');
    }

    // ---------------- pembantu ----------------

    private function items(array $items): JsonResponse
    {
        return $this->ok(['items' => $items, 'meta' => ['count' => count($items)]]);
    }

    private function limit(Request $request, int $default, int $max): int
    {
        $params = validator($request->query(), ['limit' => ['nullable', 'integer', "between:1,{$max}"]])->validate();

        return (int) ($params['limit'] ?? $default);
    }

    private function iso(?string $value): ?string
    {
        return $value ? Carbon::parse($value)->toIso8601String() : null;
    }

    /** Karakter % dan _ dari pengguna dianggap huruf biasa, bukan pola. */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}