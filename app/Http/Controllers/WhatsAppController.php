<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class WhatsAppController extends Controller
{
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        $expectedToken = config('services.whatsapp.verify_token');

        if (
            $mode === 'subscribe' &&
            is_string($expectedToken) &&
            $expectedToken !== '' &&
            is_string($token) &&
            hash_equals($expectedToken, $token) &&
            $challenge !== null
        ) {
            return response($challenge, 200)
                ->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function receive(Request $request)
    {
        $secret = config('services.whatsapp.app_secret');

        abort_unless(is_string($secret) && $secret !== '', 500);

        $signature = $request->header('X-Hub-Signature-256', '');

        $expectedSignature = 'sha256=' . hash_hmac(
            'sha256',
            $request->getContent(),
            $secret
        );

        abort_unless(
            hash_equals($expectedSignature, $signature),
            403
        );

        Log::info('Webhook de WhatsApp recibido', [
            'object' => $request->input('object'),
            'messages_count' => count(
                $request->input('entry.0.changes.0.value.messages', [])
            ),
        ]);

        return response('EVENT_RECEIVED', 200);
    }
}