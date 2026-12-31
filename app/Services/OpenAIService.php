<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

class OpenAIService
{
    public function generateReply(string $message): string
    {
        $fallback = 'Por el momento no puedo responder. 
        Inténtalo nuevamente en unos minutos.';

        $apiKey = config('services.openai.api_key');
        $model = config('services.openai.model');

        if (!is_string($apiKey) || trim($apiKey) === '') {
            Log::error('API Key de OpenAI no configurada');

            return $fallback;
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(15)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => $model,

                    'instructions' => 'Eres Brayan AI Assistant,
                    un asistente virtual especializado en atención
                    al cliente. Responde en español, de manera
                    amable, profesional y breve. Estás en una fase
                    de demostración. No inventes precios, productos
                    ni información que desconozcas.',

                    'input' => $message,

                    'reasoning' => [
                        'effort' => 'none',
                    ],

                    'max_output_tokens' => 300,

                    'store' => false,
                ]);

            if ($response->failed()) {
                Log::error('Error al consultar OpenAI', [
                    'status' => $response->status(),
                    'error_code' => $response->json('error.code'),
                ]);

                return $fallback;
            }

            $texts = [];

            foreach ($response->json('output', []) as $item) {
                if (($item['type'] ?? null) !== 'message') {
                    continue;
                }

                foreach ($item['content'] ?? [] as $content) {
                    if (($content['type'] ?? null) === 'output_text') {
                        $texts[] = $content['text'] ?? '';
                    }
                }
            }

            $reply = trim(implode("\n", $texts));

            Log::info('Respuesta de OpenAI generada', [
                'model' => $model,
                'input_tokens' => $response->json('usage.input_tokens'),
                'output_tokens' => $response->json('usage.output_tokens'),
            ]);

            return $reply !== '' ? $reply : $fallback;

        } catch (ConnectionException $e) {
            Log::error('Error de conexión con OpenAI');

            return $fallback;
        }
    }
}