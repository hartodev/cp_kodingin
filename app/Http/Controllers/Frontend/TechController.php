<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\TechLead;
use App\Models\TechQuotation;
use App\Services\Tech\TechService;
use App\Support\Rinova;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Rinova Tech publik (W6.1).
 *   GET  /tech                         halaman layanan + form konsultasi
 *   POST /tech                         kirim konsultasi
 *   GET  /tech/quotation/{token}       penawaran untuk klien (link rahasia)
 *   POST /tech/quotation/{token}/accept | reject   (wajib login, email sama)
 */
class TechController extends Controller
{
    public function __construct(private readonly TechService $tech) {}

    public function index()
    {
        abort_unless(Rinova::lineEnabled('tech'), 404);

        return view('frontend.tech.index', [
            'services'   => TechLead::SERVICES,
            'budgets'    => TechLead::BUDGETS,
            'timelines'  => TechLead::TIMELINES,
            'line'       => Rinova::line('tech'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(Rinova::lineEnabled('tech'), 404);

        // Jebakan bot: kolom tersembunyi harus kosong.
        if (filled($request->input('website'))) {
            return redirect()->route('tech.index')->with('success', 'Terima kasih, permintaan kamu sudah kami terima.');
        }

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'email'       => ['required', 'email', 'max:191'],
            'whatsapp'    => ['required', 'string', 'max:30', 'regex:/^[0-9+\s\-()]{8,30}$/'],
            'company'     => ['nullable', 'string', 'max:120'],
            'service'     => ['required', Rule::in(array_keys(TechLead::SERVICES))],
            'budget'      => ['nullable', Rule::in(array_keys(TechLead::BUDGETS))],
            'timeline'    => ['nullable', Rule::in(array_keys(TechLead::TIMELINES))],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
        ], [
            'name.required'        => 'Nama wajib diisi.',
            'email.required'       => 'Email wajib diisi.',
            'email.email'          => 'Format email tidak valid.',
            'whatsapp.required'    => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex'       => 'Nomor WhatsApp tidak valid.',
            'service.required'     => 'Pilih jenis layanan.',
            'description.required' => 'Ceritakan kebutuhan aplikasimu.',
            'description.min'      => 'Ceritakan sedikit lebih detail (minimal 20 karakter).',
        ]);

        $lead = $this->tech->createLead($data, $request->user(), $request->ip());

        return redirect()->route('tech.index')
            ->with('success', 'Terima kasih ' . $lead->name . '! Permintaan ' . $lead->number . ' sudah kami terima. Tim kami akan menghubungi lewat WhatsApp / email.');
    }

    public function quotation(string $token)
    {
        $quotation = $this->find($token);
        $user = auth()->user();

        return view('frontend.tech.quotation', [
            'q'          => $quotation->load('items'),
            'canRespond' => $quotation->canRespond(),
            'emailOk'    => $user ? $this->tech->emailMatches($quotation, $user) : false,
        ]);
    }

    public function accept(Request $request, string $token)
    {
        return $this->respond($request, $token, 'accept');
    }

    public function reject(Request $request, string $token)
    {
        return $this->respond($request, $token, 'reject');
    }

    private function respond(Request $request, string $token, string $action)
    {
        $quotation = $this->find($token);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        if (! $request->user()) {
            return redirect()->route('auth.login')->with('error', 'Masuk dulu dengan email ' . $quotation->client_email . ' untuk menanggapi penawaran.');
        }

        try {
            $action === 'accept'
                ? $this->tech->accept($quotation, $request->user(), $data['note'] ?? null)
                : $this->tech->reject($quotation, $request->user(), $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('tech.quotation', $token)->with('success', $action === 'accept'
            ? 'Terima kasih! Penawaran disetujui. Kami akan mengirim invoice DP dan jadwal pengerjaan.'
            : 'Penawaran ditolak. Terima kasih atas tanggapannya.');
    }

    private function find(string $token): TechQuotation
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{20,64}$/', $token) === 1, 404);

        $quotation = TechQuotation::where('public_token', $token)->first();
        abort_if($quotation === null || $quotation->status === 'draft', 404);

        return $quotation;
    }
}