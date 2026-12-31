<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Rinova;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Audit log (W1.5). Hanya baca. Rute dikunci dengan izin auditlog.lihat.
 * Filter tanggal memakai hari WIB; database tetap UTC.
 */
class AuditLogController extends Controller
{
    public const EXPORT_LIMIT = 10000;

    public function index(Request $request)
    {
        $logs = $this->filtered($request)
            ->with('user')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $since = now()->subDays(30);

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'filters' => $this->filters($request),
            'actors' => User::query()
                ->whereIn('id', ActivityLog::query()->whereNotNull('user_id')->select('user_id')->distinct())
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'actionGroups' => ActivityLog::query()
                ->selectRaw("SUBSTRING_INDEX(action, '.', 1) as grp, COUNT(*) as n")
                ->groupBy('grp')->orderBy('grp')->pluck('n', 'grp'),
            'summary' => [
                'total' => ActivityLog::count(),
                'month' => ActivityLog::where('created_at', '>=', $since)->count(),
                'failed' => ActivityLog::where('created_at', '>=', $since)->where('status', '>=', 400)->count(),
                'logins_failed' => ActivityLog::where('created_at', '>=', $since)->where('action', 'auth.gagal')->count(),
            ],
        ]);
    }

    public function show(ActivityLog $activityLog)
    {
        $activityLog->load('user');

        $subject = null;
        if ($activityLog->subject_type && $activityLog->subject_id) {
            try {
                $class = $activityLog->subject_type;
                if (class_exists($class)) {
                    $subject = $class::query()->find($activityLog->subject_id);
                }
            } catch (Throwable) {
                $subject = null;
            }
        }

        return view('admin.audit-logs.show', [
            'log' => $activityLog,
            'subject' => $subject,
            'related' => ActivityLog::with('user')
                ->where('id', '!=', $activityLog->id)
                ->where('user_id', $activityLog->user_id)
                ->whereBetween('created_at', [
                    $activityLog->created_at->copy()->subMinutes(30),
                    $activityLog->created_at->copy()->addMinutes(30),
                ])
                ->latest('id')->limit(10)->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('user')->latest('id')->limit(self::EXPORT_LIMIT);
        $name = 'audit-log-' . Rinova::localTime(now())->format('Ymd-His') . '.csv';

        ActivityLog::record('auditlog.export', 'Ekspor audit log (CSV)', null, ['filter' => $this->filters($request)], $request->user(), 200);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['ID', 'Waktu (WIB)', 'Oleh', 'Email', 'Aksi', 'Keterangan', 'Metode', 'Rute', 'Status', 'IP', 'Subjek', 'Data'], ';');

            foreach ($query->cursor() as $log) {
                fputcsv($out, [
                    $log->id,
                    Rinova::wib($log->created_at, 'Y-m-d H:i:s'),
                    $log->user->name ?? 'Sistem',
                    $log->user->email ?? '',
                    $log->action,
                    $log->description,
                    $log->method,
                    $log->route,
                    $log->status,
                    $log->ip,
                    $log->subject_type ? class_basename($log->subject_type) . '#' . $log->subject_id : '',
                    $log->properties ? json_encode($log->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
                ], ';');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------

    /** @return array<string,string|null> */
    private function filters(Request $request): array
    {
        $status = $request->input('status');

        return [
            'q' => trim((string) $request->input('q')) ?: null,
            'user' => $request->filled('user') ? (string) (int) $request->input('user') : null,
            'grup' => preg_replace('/[^a-z_]/', '', (string) $request->input('grup')) ?: null,
            'status' => in_array($status, ['ok', 'gagal'], true) ? $status : null,
            'dari' => $this->date($request->input('dari')),
            'sampai' => $this->date($request->input('sampai')),
        ];
    }

    private function filtered(Request $request): Builder
    {
        $f = $this->filters($request);
        $tz = Rinova::timezone();

        return ActivityLog::query()
            ->when($f['q'], fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->where('description', 'like', "%{$term}%")
                    ->orWhere('action', 'like', "%{$term}%")
                    ->orWhere('route', 'like', "%{$term}%")
                    ->orWhere('ip', 'like', "%{$term}%");
            }))
            ->when($f['user'], fn ($q, $id) => $q->where('user_id', (int) $id))
            ->when($f['grup'], fn ($q, $grp) => $q->where(function ($q) use ($grp) {
                $q->where('action', $grp)->orWhere('action', 'like', $grp . '.%');
            }))
            ->when($f['status'] === 'ok', fn ($q) => $q->where(fn ($q) => $q->whereNull('status')->orWhere('status', '<', 400)))
            ->when($f['status'] === 'gagal', fn ($q) => $q->where('status', '>=', 400))
            ->when($f['dari'], fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
            ->when($f['sampai'], fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc()));
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }
}