<?php

namespace App\Http\Controllers\User;

// php artisan make:controller User/YoutubeVerificationController

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Models\YoutubeVerification;
use App\Support\OrderFlow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class YoutubeVerificationController extends Controller
{
    // GET /dashboard/verification/{order}/status
    public function status(Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $order->load(['items.course', 'youtubeVerification']);

        $youtubeChannelUrl  = Setting::get('youtube_channel_url');
        $youtubeChannelName = Setting::get('youtube_channel_name');

        return view('user.verification-status', compact(
            'order',
            'youtubeChannelUrl',
            'youtubeChannelName'
        ));
    }

    // POST /dashboard/verification/{order}/submit
    // Order "pending" (pertama kali) atau "failed" (kirim ulang setelah ditolak), sama dengan API mobile.
    public function submit(Request $request, Order $order)
    {
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }

        $order->load('youtubeVerification');

        if (! OrderFlow::canSubmitVerification($order)) {
            return back()->with('error', $this->blockedMessage($order));
        }

        $request->validate([
            'youtube_channel_name' => 'required|string|max:255',
            'youtube_channel_url'  => 'required|url|max:255',
            'proof_image'          => 'required|image|mimes:jpg,jpeg,png,webp|max:3072',
        ], [
            'youtube_channel_name.required' => 'Nama channel YouTube wajib diisi.',
            'youtube_channel_url.required'  => 'URL channel YouTube wajib diisi.',
            'youtube_channel_url.url'       => 'URL channel YouTube tidak valid.',
            'proof_image.required'          => 'Screenshot bukti subscribe wajib diupload.',
            'proof_image.image'             => 'File harus berupa gambar.',
            'proof_image.max'               => 'Ukuran gambar maksimal 3MB.',
        ]);

        $path     = $request->file('proof_image')->store('verifications', 'public');
        $oldProof = null;

        try {
            $ok = DB::transaction(function () use ($request, $order, $path, &$oldProof) {
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->first();
                $locked?->load('youtubeVerification');

                if ($locked === null || ! OrderFlow::canSubmitVerification($locked)) {
                    return false;
                }

                $data = [
                    'youtube_channel_name' => $request->youtube_channel_name,
                    'youtube_channel_url'  => $request->youtube_channel_url,
                    'proof_image'          => $path,
                    'status'               => 'pending',
                    'admin_note'           => null,
                    'verified_by'          => null,
                    'verified_at'          => null,
                ];

                if ($locked->youtubeVerification) {
                    $oldProof = $locked->youtubeVerification->proof_image;
                    $locked->youtubeVerification->update($data);
                } else {
                    YoutubeVerification::create($data + [
                        'user_id'  => auth()->id(),
                        'order_id' => $locked->id,
                    ]);
                }

                $locked->update(['status' => 'waiting_verification', 'admin_note' => null]);

                return true;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        if (! $ok) {
            Storage::disk('public')->delete($path);

            return back()->with('error', $this->blockedMessage($order->fresh('youtubeVerification') ?? $order));
        }

        if ($oldProof && $oldProof !== $path && str_starts_with(ltrim($oldProof, '/'), 'verifications/')) {
            Storage::disk('public')->delete(ltrim($oldProof, '/'));
        }

        return redirect()->route('user.verification.status', $order)
            ->with('success', 'Bukti verifikasi berhasil dikirim! Admin akan mereview dalam 1x24 jam.');
    }

    private function blockedMessage(Order $order): string
    {
        return match ($order->status) {
            'waiting_verification' => 'Kamu sudah mengirim bukti verifikasi. Tunggu review dari admin.',
            'verified'             => 'Order ini sudah terverifikasi.',
            'cancelled'            => 'Order ini sudah dibatalkan.',
            default                => 'Order ini sudah diproses sebelumnya.',
        };
    }
}