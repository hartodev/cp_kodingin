<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat setiap aksi yang mengubah data di panel admin (rute bernama admin.*,
 * metode POST/PUT/PATCH/DELETE) ke tabel activity_logs.
 * Isian password dan token tidak pernah dicatat.
 */
class LogAdminActivity
{
    private const SKIP_ROUTES = ['admin.login.store', 'admin.logout', 'admin.password.email', 'admin.password.update'];

    private const SECRET_KEYS = ['password', 'password_confirmation', 'current_password', '_token', '_method', 'token', 'lock'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $route = $request->route()?->getName() ?? '';

        if (
            in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && str_starts_with($route, 'admin.')
            && ! in_array($route, self::SKIP_ROUTES, true)
            && $request->user() !== null
        ) {
            ActivityLog::record(
                $route,
                $this->describe($request->method(), $route),
                $this->subject($request),
                ['input' => $this->input($request)],
                $request->user(),
                $response->getStatusCode()
            );
        }

        return $response;
    }

    private function describe(string $method, string $route): string
    {
        $verb = match ($method) {
            'DELETE' => 'Hapus',
            'PUT', 'PATCH' => 'Ubah',
            default => 'Simpan',
        };

        $name = Str::of($route)->after('admin.')->replace(['.', '-'], ' ')->toString();

        return $verb . ': ' . $name;
    }

    private function subject(Request $request): ?Model
    {
        foreach (array_reverse($request->route()?->parameters() ?? []) as $value) {
            if ($value instanceof Model) {
                return $value;
            }
        }

        return null;
    }

    /** @return array<string,mixed> */
    private function input(Request $request): array
    {
        $out = [];
        $count = 0;

        foreach ($request->all() as $key => $value) {
            if (++$count > 40) {
                $out['...'] = 'dipotong';
                break;
            }

            $out[$key] = in_array(strtolower((string) $key), self::SECRET_KEYS, true)
                ? '[disembunyikan]'
                : $this->clean($value);
        }

        return $out;
    }

    private function clean(mixed $value, int $depth = 0): mixed
    {
        if ($value instanceof UploadedFile) {
            return '[file] ' . $value->getClientOriginalName();
        }

        if (is_array($value)) {
            if ($depth >= 2) {
                return '[daftar ' . count($value) . ' item]';
            }

            return array_map(fn ($v) => $this->clean($v, $depth + 1), array_slice($value, 0, 20, true));
        }

        if (is_string($value)) {
            return Str::limit($value, 300);
        }

        return $value;
    }
}