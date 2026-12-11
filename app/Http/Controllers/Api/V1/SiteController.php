<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\Content\ContactRequest;
use App\Models\Contact;
use App\Models\Faq;
use App\Models\Portfolio;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Testimonial;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Informasi situs dan konten pendukung (publik).
 *
 *   GET  /api/v1/site            identitas, kontak, channel YouTube, sosial media
 *   GET  /api/v1/faqs
 *   GET  /api/v1/testimonials
 *   GET  /api/v1/portfolios?type=web|mobile|design|other
 *   POST /api/v1/contact         {name, email, subject?, message}
 */
class SiteController extends ApiController
{
    private const SETTING_KEYS = [
        'site_name', 'site_tagline', 'site_description', 'site_email', 'site_phone',
        'site_address', 'site_logo', 'youtube_channel_name', 'youtube_channel_url',
        'footer_copyright', 'footer_description',
    ];

    private const PORTFOLIO_TYPES = [
        'web'    => 'Web',
        'mobile' => 'Mobile',
        'design' => 'Desain',
        'other'  => 'Lainnya',
    ];

    public function site(): JsonResponse
    {
        $s = Setting::query()->whereIn('key', self::SETTING_KEYS)->pluck('value', 'key');

        $phone = (string) ($s['site_phone'] ?? '');
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $this->ok([
            'name'        => $s['site_name'] ?? config('app.name'),
            'tagline'     => $s['site_tagline'] ?? null,
            'description' => $s['site_description'] ?? null,
            'logo_url'    => MediaUrl::make($s['site_logo'] ?? null),
            'website_url' => url('/'),
            'contact'     => [
                'email'        => $s['site_email'] ?? null,
                'phone'        => $phone !== '' ? $phone : null,
                'whatsapp_url' => $digits !== '' ? 'https://wa.me/' . $digits : null,
                'address'      => $s['site_address'] ?? null,
            ],
            'youtube'     => [
                'channel_name' => $s['youtube_channel_name'] ?? null,
                'channel_url'  => $s['youtube_channel_url'] ?? null,
            ],
            'socials'     => SocialLink::query()->active()->get()->map(fn(SocialLink $l) => [
                'platform' => $l->platform,
                'icon'     => $l->icon,
                'key'      => strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $l->platform) ?? ''),
                'url'      => $l->url,
            ])->values(),
            'footer'      => [
                'copyright'   => $s['footer_copyright'] ?? null,
                'description' => $s['footer_description'] ?? null,
            ],
        ]);
    }

    public function faqs(): JsonResponse
    {
        $items = Faq::query()
            ->where('status', true)
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(fn(Faq $f) => [
                'id'       => (int) $f->id,
                'question' => $f->question,
                'answer'   => $f->answer,
            ])
            ->values();

        return $this->ok(['items' => $items]);
    }

    public function testimonials(): JsonResponse
    {
        $items = Testimonial::query()
            ->where('status', true)
            ->orderBy('order')
            ->orderByDesc('id')
            ->get()
            ->map(fn(Testimonial $t) => [
                'id'        => (int) $t->id,
                'name'      => $t->name,
                'title'     => $t->title,
                'image_url' => MediaUrl::make($t->image),
                'review'    => $t->review,
                'rating'    => (int) $t->rating,
            ])
            ->values();

        return $this->ok(['items' => $items]);
    }

    public function portfolios(Request $request): JsonResponse
    {
        $params = validator($request->query(), [
            'type' => ['nullable', Rule::in(array_keys(self::PORTFOLIO_TYPES))],
        ], [
            'type.in' => 'Jenis portofolio tidak dikenal.',
        ])->validate();

        $items = Portfolio::query()
            ->where('status', true)
            ->when(! empty($params['type']), fn($q) => $q->where('type', $params['type']))
            ->orderBy('order')
            ->orderByDesc('id')
            ->get()
            ->map(fn(Portfolio $p) => [
                'id'            => (int) $p->id,
                'title'         => $p->title,
                'description'   => $p->description,
                'thumbnail_url' => MediaUrl::make($p->thumbnail),
                'project_url'   => $p->project_url,
                'github_url'    => $p->github_url,
                'type'          => $p->type,
                'type_label'    => self::PORTFOLIO_TYPES[$p->type] ?? ucfirst((string) $p->type),
            ])
            ->values();

        $types = Portfolio::query()
            ->where('status', true)
            ->distinct()
            ->pluck('type')
            ->filter()
            ->map(fn($type) => ['value' => $type, 'label' => self::PORTFOLIO_TYPES[$type] ?? ucfirst((string) $type)])
            ->values();

        return $this->ok(['items' => $items, 'types' => $types]);
    }

    public function contact(ContactRequest $request): JsonResponse
    {
        Contact::create([
            'name'    => $request->validated('name'),
            'email'   => $request->validated('email'),
            'subject' => $request->validated('subject'),
            'message' => $request->validated('message'),
            'is_read' => false,
        ]);

        return $this->created(null, 'Pesan berhasil dikirim! Kami akan menghubungi kamu segera.');
    }
}