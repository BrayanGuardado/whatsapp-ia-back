<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Services\ServiceCatalogService;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use Tests\TestCase;

class WhatsAppAssistantTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.app_secret' => 'test-secret',
            'services.whatsapp.phone_number_id' => '1000',
            'services.whatsapp.access_token' => 'test-token',
            'services.openai.api_key' => 'test-key',
            'services.openai.model' => 'test-model',
            'services.openai.test_recipient' => '525500000000',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/*' => Http::response([
                'output' => [[
                    'type' => 'message',
                    'content' => [['type' => 'output_text', 'text' => 'Respuesta de prueba']],
                ]],
            ]),
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]]),
        ]);
    }

    public function test_it_sends_the_catalog_to_openai_and_the_reply_to_whatsapp(): void
    {
        $this->partialMock(ServiceCatalogService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getAvailableServices')->once()->andReturn(new Collection([
                new Service([
                    'name' => 'Servicio de prueba',
                    'description' => 'Descripción de prueba',
                    'price' => 1234.5,
                ]),
            ]));
        });

        $this->sendWebhook('5215500000000', '¿Qué servicios tienen?')->assertOk();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.openai.com/v1/responses'
            && $request['model'] === 'test-model'
            && ! str_contains($request['instructions'], 'Servicio de prueba')
            && $request['input'][0]['role'] === 'developer'
            && str_contains(
                $request['input'][0]['content'],
                '{"nombre":"Servicio de prueba","descripcion":"Descripción de prueba","precio":"1234.50","moneda":"MXN"}'
            )
            && $request['input'][1] === ['role' => 'user', 'content' => '¿Qué servicios tienen?']);

        $this->assertWhatsAppMessageSent('Respuesta de prueba');
    }

    public function test_it_replies_without_calling_openai_when_the_database_is_unavailable(): void
    {
        $this->mock(ServiceCatalogService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getCatalogContext')->once()->andThrow(
                new QueryException('testing', 'select 1', [], new Exception('Connection refused'))
            );
        });

        $this->sendWebhook('525500000000', 'Hola')->assertOk();

        Http::assertSentCount(1);
        $this->assertWhatsAppMessageSent(
            'Por el momento no puedo consultar nuestro catálogo de servicios. Inténtalo nuevamente en unos minutos.'
        );
    }

    public function test_it_ignores_unauthorized_numbers(): void
    {
        $this->mock(ServiceCatalogService::class)->shouldNotReceive('getCatalogContext');

        $this->sendWebhook('525599999999', 'Hola')->assertOk();

        Http::assertNothingSent();
    }

    public function test_it_rejects_invalid_signatures(): void
    {
        $this->mock(ServiceCatalogService::class)->shouldNotReceive('getCatalogContext');

        $this->sendWebhook('525500000000', 'Hola', 'sha256=invalid')->assertForbidden();

        Http::assertNothingSent();
    }

    private function sendWebhook(string $from, string $text, ?string $signature = null): TestResponse
    {
        $payload = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => [[
                'field' => 'messages',
                'value' => [
                    'metadata' => ['phone_number_id' => '1000'],
                    'messages' => [['from' => $from, 'type' => 'text', 'text' => ['body' => $text]]],
                ],
            ]]]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature ?? 'sha256='.hash_hmac('sha256', $payload, 'test-secret'),
        ], $payload);
    }

    private function assertWhatsAppMessageSent(string $body): void
    {
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://graph.facebook.com/')
            && $request['to'] === '525500000000'
            && $request['text']['body'] === $body);
    }
}
