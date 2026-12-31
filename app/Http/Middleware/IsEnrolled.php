<?php

namespace App\Http\Middleware;

use App\Models\Course;
use App\Models\Enrollment;
use App\Support\ApiEnvelope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsEnrolled
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $json = $request->is('api/*') || $request->expectsJson();

        if ($user === null) {
            if ($json) {
                return ApiEnvelope::json(false, 'Silakan login terlebih dahulu.', null, 401);
            }

            return redirect()->route($request->is('admin', 'admin/*') ? 'admin.login' : 'auth.login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        // Admin bisa akses semua kursus
        if ($user->role === 'admin') {
            return $next($request);
        }

        $courseId = $this->courseId($request->route('course'));

        if ($courseId === null) {
            if ($json) {
                return ApiEnvelope::json(false, 'Kursus tidak ditemukan.', null, 404);
            }

            abort(404);
        }

        $enrolled = Enrollment::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->where('have_access', true)
            ->exists();

        if (! $enrolled) {
            if ($json) {
                return ApiEnvelope::json(false, 'Kamu belum memiliki akses ke kursus ini.', null, 403);
            }

            return redirect()->route('user.my-courses')
                ->with('error', 'Kamu belum memiliki akses ke kursus ini. Selesaikan order (subscribe YouTube atau pembayaran QRIS) terlebih dahulu.');
        }

        return $next($request);
    }

    /** Parameter {course} bisa berupa model (route binding), id, atau slug. */
    private function courseId(mixed $course): ?int
    {
        if ($course instanceof Course) {
            return (int) $course->id;
        }

        if (is_numeric($course)) {
            return (int) $course;
        }

        if (is_string($course) && $course !== '') {
            $id = Course::where('slug', $course)->value('id');

            return $id === null ? null : (int) $id;
        }

        return null;
    }
}