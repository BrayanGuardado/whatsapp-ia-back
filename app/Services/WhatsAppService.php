<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function sendMessage(string $to, string $message): array
    {
        $token = config('services.whatsapp.access_token');
        $phoneId = config('services.whatsapp.phone_number_id');
        $version = config('services.whatsapp.api_version');

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(10)
            ->post(
                "https://graph.facebook.com/{$version}/{$phoneId}/messages",
                [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => [
                        'body' => $message,
                    ],
                ]
            );

        $response->throw();

        return $response->json();
    }
}