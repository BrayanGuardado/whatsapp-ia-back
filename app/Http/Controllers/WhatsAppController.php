<?php

namespace App\Http\Controllers;

use App\Services\BusinessInformationService;
use App\Services\ConversationService;
use App\Services\OpenAIService;
use App\Services\ServiceCatalogService;
use App\Services\WhatsAppService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppController extends Controller
{
    private const ASSISTANT_UNAVAILABLE = 'Por el momento no puedo responder. Inténtalo nuevamente en unos minutos.';

    private const DATABASE_UNAVAILABLE = 'Por el momento no puedo consultar nuestra información. Inténtalo nuevamente en unos minutos.';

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

    public function receive(
        Request $request,
        WhatsAppService $whatsappService,
        OpenAIService $openAIService,
        ServiceCatalogService $serviceCatalogService,
        BusinessInformationService $businessInformationService,
        ConversationService $conversationService
    ) {
        // Validar la firma de Meta.
        $secret = config('services.whatsapp.app_secret');

        abort_unless(is_string($secret) && $secret !== '', 500);

        $signature = $request->header('X-Hub-Signature-256', '');

        $expectedSignature = 'sha256='.hash_hmac(
            'sha256',
            $request->getContent(),
            $secret
        );

        abort_unless(
            hash_equals($expectedSignature, $signature),
            403
        );

        // Verificar que el evento corresponda a WhatsApp.
        if ($request->input('object') !== 'whatsapp_business_account') {
            return response('EVENT_RECEIVED', 200);
        }

        Log::info('Webhook de WhatsApp recibido');

        // Recorrer los eventos recibidos.
        foreach ($request->input('entry', []) as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {

                if (($change['field'] ?? null) !== 'messages') {
                    continue;
                }

                $value = $change['value'] ?? [];

                $phoneId = data_get(
                    $value,
                    'metadata.phone_number_id'
                );

                // Aceptar únicamente nuestro número configurado.
                if (
                    (string) $phoneId !==
                    (string) config('services.whatsapp.phone_number_id')
                ) {
                    continue;
                }

                $messages = $value['messages'] ?? [];

                foreach ($messages as $message) {

                    // Procesar únicamente mensajes de texto.
                    if (($message['type'] ?? null) !== 'text') {
                        continue;
                    }

                    $from = $message['from'] ?? null;
                    $text = $message['text']['body'] ?? null;
                    $messageId = $message['id'] ?? null;

                    // Validar los datos del mensaje.
                    if (
                        ! is_string($from) ||
                        $from === '' ||
                        ! is_string($text) ||
                        trim($text) === '' ||
                        ! is_string($messageId) ||
                        $messageId === ''
                    ) {
                        continue;
                    }

                    Log::info('Mensaje de texto recibido', [
                        'prefix' => substr($from, 0, 3),
                        'length' => strlen($from),
                    ]);

                    // Normalizar números mexicanos durante esta prueba.
                    if (preg_match('/^521[0-9]{10}$/D', $from)) {
                        $from = '52'.substr($from, 3);

                        Log::info(
                            'Formato de número mexicano normalizado'
                        );
                    }

                    // Restringir el uso de IA al destinatario autorizado.
                    $testRecipient = (string) config(
                        'services.openai.test_recipient'
                    );

                    if (
                        $testRecipient === '' ||
                        $from !== $testRecipient
                    ) {
                        Log::info('Destinatario no autorizado para IA');

                        continue;
                    }

                    $reply = null;
                    $notice = self::ASSISTANT_UNAVAILABLE;

                    try {
                        // Registrar el mensaje y descartar reenvíos de Meta.
                        $incomingMessage = $conversationService->registerIncomingMessage(
                            $from,
                            $messageId,
                            $text
                        );

                        if ($incomingMessage === null) {
                            Log::info('Mensaje duplicado ignorado');

                            continue;
                        }

                        // Generar una respuesta con la información vigente.
                        $reply = $openAIService->generateReply(
                            $from,
                            $text,
                            $serviceCatalogService->getCatalogContext(),
                            $businessInformationService->getBusinessContext(),
                            $conversationService->getHistoryBefore($incomingMessage)
                        );
                    } catch (QueryException $exception) {
                        Log::error('Error al consultar la base de datos del asistente', [
                            'error_code' => $exception->getCode(),
                        ]);

                        $notice = self::DATABASE_UNAVAILABLE;
                    }

                    try {
                        // Enviar la respuesta generada a WhatsApp.
                        $whatsappService->sendMessage(
                            $from,
                            $reply ?? $notice
                        );

                        Log::info(
                            'Respuesta automática aceptada por Meta'
                        );

                        // Los avisos de error no forman parte de la memoria.
                        if ($reply !== null) {
                            $conversationService->registerReply($from, $reply);
                        }

                    } catch (RequestException $exception) {

                        Log::error('Error al enviar mensaje de WhatsApp', [
                            'status' => $exception->response->status(),

                            'error_code' => $exception->response
                                ->json('error.code'),

                            'error_subcode' => $exception->response
                                ->json('error.error_subcode'),
                        ]);

                    } catch (ConnectionException $exception) {

                        Log::error(
                            'Error de conexión con WhatsApp Cloud API'
                        );

                    } catch (QueryException $exception) {

                        Log::error('Error al guardar la respuesta del asistente', [
                            'error_code' => $exception->getCode(),
                        ]);
                    }
                }
            }
        }

        return response('EVENT_RECEIVED', 200);
    }
}
