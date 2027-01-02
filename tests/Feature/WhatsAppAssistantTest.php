<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\WhatsAppMessage;
use App\Services\BusinessInformationService;
use App\Services\ConversationService;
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

    public function test_it_replies_using_the_catalog_business_information_and_history(): void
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
        $this->mockBusinessInformation();

        $history = [
            ['role' => 'user', 'content' => 'Busco un sitio'],
            ['role' => 'assistant', 'content' => 'Te sugiero el Servicio de prueba'],
        ];
        $incomingMessage = new WhatsAppMessage;

        $this->mock(ConversationService::class, function (MockInterface $mock) use ($history, $incomingMessage): void {
            $mock->shouldReceive('registerIncomingMessage')->once()
                ->with('525500000000', 'wamid.incoming', '¿Y ese cuánto cuesta?')->andReturn($incomingMessage);
            $mock->shouldReceive('getHistoryBefore')->once()->with($incomingMessage)->andReturn($history);
            $mock->shouldReceive('registerReply')->once()->with('525500000000', 'Respuesta de prueba');
        });

        $this->sendWebhook('5215500000000', '¿Y ese cuánto cuesta?')->assertOk();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.openai.com/v1/responses'
            && $request['model'] === 'test-model'
            && ! str_contains($request['instructions'], 'Servicio de prueba')
            && $request['input'] === [
                [
                    'role' => 'developer',
                    'content' => "Catálogo vigente de servicios (JSON):\n"
                        .'[{"id":null,"nombre":"Servicio de prueba","descripcion":"Descripción de prueba","precio":"1234.50","moneda":"MXN"}]',
                ],
                [
                    'role' => 'developer',
                    'content' => "Información vigente del negocio (JSON):\n"
                        .'[{"tema":"Horario","informacion":"Lunes a viernes"}]',
                ],
                ...$history,
                ['role' => 'user', 'content' => '¿Y ese cuánto cuesta?'],
            ]);

        $this->assertWhatsAppMessageSent('Respuesta de prueba');
    }

    public function test_it_ignores_messages_that_were_already_received(): void
    {
        $this->mock(ConversationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('registerIncomingMessage')->once()->andReturnNull();
            $mock->shouldNotReceive('registerReply');
        });

        $this->sendWebhook('525500000000', 'Hola')->assertOk();

        Http::assertNothingSent();
    }

    public function test_it_does_not_remember_the_notice_sent_when_openai_fails(): void
    {
        config(['services.openai.api_key' => null]);

        $this->mock(ServiceCatalogService::class)->shouldReceive('getCatalogContext')->andReturn([]);
        $this->mockBusinessInformation();
        $this->mock(ConversationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('registerIncomingMessage')->once()->andReturn(new WhatsAppMessage);
            $mock->shouldReceive('getHistoryBefore')->once()->andReturn([]);
            $mock->shouldNotReceive('registerReply');
        });

        $this->sendWebhook('525500000000', 'Hola')->assertOk();

        Http::assertSentCount(1);
        $this->assertWhatsAppMessageSent('Por el momento no puedo responder. Inténtalo nuevamente en unos minutos.');
    }

    public function test_it_replies_without_calling_openai_when_the_database_is_unavailable(): void
    {
        $this->mock(ConversationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('registerIncomingMessage')->once()->andThrow(
                new QueryException('testing', 'select 1', [], new Exception('Connection refused'))
            );
            $mock->shouldNotReceive('registerReply');
        });

        $this->sendWebhook('525500000000', 'Hola')->assertOk();

        Http::assertSentCount(1);
        $this->assertWhatsAppMessageSent(
            'Por el momento no puedo consultar nuestra información. Inténtalo nuevamente en unos minutos.'
        );
    }

    public function test_it_ignores_unauthorized_numbers(): void
    {
        $this->mock(ConversationService::class)->shouldNotReceive('registerIncomingMessage');

        $this->sendWebhook('525599999999', 'Hola')->assertOk();

        Http::assertNothingSent();
    }

    public function test_it_rejects_invalid_signatures(): void
    {
        $this->mock(ConversationService::class)->shouldNotReceive('registerIncomingMessage');

        $this->sendWebhook('525500000000', 'Hola', 'sha256=invalid')->assertForbidden();

        Http::assertNothingSent();
    }

    private function mockBusinessInformation(): void
    {
        $this->mock(BusinessInformationService::class)
            ->shouldReceive('getBusinessContext')
            ->andReturn([['tema' => 'Horario', 'informacion' => 'Lunes a viernes']]);
    }

    private function sendWebhook(string $from, string $text, ?string $signature = null): TestResponse
    {
        $payload = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => [[
                'field' => 'messages',
                'value' => [
                    'metadata' => ['phone_number_id' => '1000'],
                    'messages' => [['id' => 'wamid.incoming', 'from' => $from, 'type' => 'text', 'text' => ['body' => $text]]],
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
