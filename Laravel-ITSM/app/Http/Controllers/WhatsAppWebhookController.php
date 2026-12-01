<?php

namespace App\Http\Controllers;

use App\Services\WhatsAppIntake;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;

final class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request, WhatsAppIntake $intake): JsonResponse
    {
        $receivedAt = now();
        $body = $request->getContent();
        abort_if(strlen($body) > 7_500_000, 413);

        $secret = config('openwa.webhook_secret');
        $appKey = config('app.key');
        if (! $secret && app()->isLocal() && $appKey) {
            $secret = hash_hmac('sha256', 'itsm-sprint-1.3-probe', $appKey);
        }
        abort_unless(is_string($secret) && $secret !== '', 503);

        $expected = 'sha256='.hash_hmac('sha256', $body, $secret);
        if (! hash_equals($expected, (string) $request->header('X-OpenWA-Signature'))) {
            $intake->logUnauthenticated($receivedAt);
            abort(401);
        }

        try {
            $payload = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(400, 'JSON tidak valid.');
        }

        abort_unless(is_array($payload) && is_string($payload['event'] ?? null), 400);
        if ($payload['event'] !== 'message.received') {
            return response()->json(['received' => true, 'result' => 'diabaikan']);
        }

        return response()->json($intake->receive($payload, $receivedAt));
    }
}
