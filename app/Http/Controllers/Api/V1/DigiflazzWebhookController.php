<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Ppob\PpobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/ppob/digiflazz/webhook  (Webhook URL di dashboard Digiflazz, dengan secret)
 * Signature: X-Hub-Signature = "sha1=" + HMAC-SHA1(body mentah, DIGIFLAZZ_WEBHOOK_SECRET).
 */
class DigiflazzWebhookController extends Controller
{
    public function __invoke(Request $request, PpobService $ppob): JsonResponse
    {
        $result = $ppob->webhook($request->getContent(), $request->header('X-Hub-Signature'));

        return match ($result) {
            'bad_signature' => response()->json(['status' => false, 'message' => 'Signature tidak valid.'], 403),
            'ignored'       => response()->json(['status' => true, 'message' => 'Diabaikan.']),
            default         => response()->json(['status' => true, 'message' => 'OK']),
        };
    }
}