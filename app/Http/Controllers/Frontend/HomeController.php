<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\Enrollment;
use App\Models\Faq;
use App\Models\Portfolio;
use App\Models\Review;
use App\Models\Testimonial;
use App\Support\Rinova;
use Throwable;

/** Beranda RINOVA (W3.1): perkenalan lini, kursus unggulan, testimoni, FAQ. */
class HomeController extends Controller
{
    public function index()
    {
        $banners = Banner::where('status', true)->orderBy('order')->get();

        $categories = CourseCategory::active()
            ->withCount(['courses' => fn ($q) => $q->where('status', 'active')])
            ->get()
            ->filter(fn ($c) => $c->courses_count > 0)
            ->values();

        $featuredCourses = Course::with(['category', 'level'])
            ->where('status', 'active')
            ->withCount(['enrollments' => fn ($q) => $q->where('have_access', true)])
            ->withAvg('reviews', 'rating')
            ->orderByDesc('enrollments_count')
            ->latest()
            ->limit(6)
            ->get();

        $testimonials = Testimonial::where('status', true)->orderBy('order')->limit(6)->get();
        $faqs = Faq::where('status', true)->orderBy('order')->limit(8)->get();
        $portfolios = Portfolio::where('status', true)->orderBy('order')->limit(6)->get();

        try {
            $rating = (float) Review::where('status', true)->avg('rating');
        } catch (Throwable) {
            $rating = 0.0;
        }

        $lines = Rinova::lines();

        $stats = [
            'total_courses' => Course::where('status', 'active')->count(),
            'total_enrollments' => Enrollment::where('have_access', true)->count(),
            'total_categories' => $categories->count(),
            'rating' => $rating > 0 ? round($rating, 1) : null,
            'lines_active' => count(array_filter($lines, fn ($l) => $l['enabled'])),
            'lines_total' => count($lines),
        ];

        return view('frontend.home', [
            'banners' => $banners,
            'categories' => $categories,
            'featuredCourses' => $featuredCourses,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
            'portfolios' => $portfolios,
            'stats' => $stats,
            'lines' => $lines,
            'whatsapp' => Rinova::whatsappUrl(),
        ]);
    }
}