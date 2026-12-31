<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/payments/midtrans/notify  (Notification URL di dashboard Midtrans)
 *
 * - signature_key salah            -> 403 (Midtrans tidak perlu mengulang)
 * - order tidak dikenal            -> 200 "diabaikan" (mis. tombol uji di dashboard)
 * - Midtrans API status tidak bisa dihubungi / handler galat -> 500 (Midtrans mengirim ulang)
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, PaymentService $payments): JsonResponse
    {
        $body = $request->json()->all() ?: $request->all();

        try {
            $result = $payments->handleNotification($body, $request->ip());
        } catch (PaymentException $e) {
            report($e);

            return response()->json(['status' => false, 'message' => 'Status belum bisa diverifikasi.'], 500);
        }

        return match ($result) {
            'bad_signature' => response()->json(['status' => false, 'message' => 'Signature tidak valid.'], 403),
            'ignored'       => response()->json(['status' => true, 'message' => 'Diabaikan.']),
            'mismatch'      => response()->json(['status' => true, 'message' => 'Nominal tidak cocok, dicatat.']),
            default         => response()->json(['status' => true, 'message' => 'OK']),
        };
    }
}