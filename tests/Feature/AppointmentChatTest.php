<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Services\OpenAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AppointmentChatTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.openai.api_key' => 'test-key', 'services.openai.model' => 'test-model']);

        $this->service = Service::create([
            'name' => 'Landing Page',
            'description' => 'Descripción de prueba',
            'price' => 1000,
        ]);

        Http::preventStrayRequests();
    }

    public function test_it_registers_the_appointment_and_returns_the_result_to_openai(): void
    {
        Http::fakeSequence('api.openai.com/*')
            ->push($this->functionCall(['client_name' => 'Juan Pérez', 'service_id' => $this->service->id]))
            ->push($this->textReply('Cita registrada'));

        $this->assertSame('Cita registrada', $this->generateReply());

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseHas('appointments', [
            'client_name' => 'Juan Pérez',
            'client_phone' => '525500000000',
            'service_id' => $this->service->id,
            'status' => 'pending',
        ]);

        $result = $this->functionResult();
        $this->assertTrue($result['success']);
        $this->assertSame(Appointment::sole()->id, $result['folio']);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->body(), '525500000000'));
    }

    public function test_it_returns_validation_errors_to_openai_without_saving(): void
    {
        Http::fakeSequence('api.openai.com/*')
            ->push($this->functionCall(['client_name' => '', 'service_id' => 9999]))
            ->push($this->textReply('¿Cuál es tu nombre?'));

        $this->assertSame('¿Cuál es tu nombre?', $this->generateReply());

        $this->assertDatabaseEmpty('appointments');
        $result = $this->functionResult();
        $this->assertFalse($result['success']);
        $this->assertSame(['client_name', 'service_id'], array_keys($result['errors']));
    }

    public function test_it_confirms_the_folio_when_openai_fails_after_saving(): void
    {
        Http::fakeSequence('api.openai.com/*')
            ->push($this->functionCall(['client_name' => 'Juan Pérez', 'service_id' => $this->service->id]))
            ->push([], 500);

        $reply = $this->generateReply();

        $this->assertSame(
            'Tu solicitud de cita quedó registrada con el folio '.Appointment::sole()->id.'.',
            $reply
        );
    }

    public function test_it_sends_each_tool_only_once(): void
    {
        Http::fake(['api.openai.com/*' => Http::response($this->textReply('Hola'))]);

        $this->generateReply();

        $tools = Http::recorded()->first()[0]['tools'];
        $this->assertSame(['create_appointment'], array_column($tools, 'name'));
    }

    private function generateReply(): ?string
    {
        return app(OpenAIService::class)->generateReply('525500000000', 'Sí, confirmo', [], []);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function functionCall(array $arguments): array
    {
        return ['output' => [[
            'type' => 'function_call',
            'id' => 'fc_test',
            'call_id' => 'call_test',
            'name' => 'create_appointment',
            'arguments' => json_encode($arguments, JSON_THROW_ON_ERROR),
        ]]];
    }

    /**
     * @return array<string, mixed>
     */
    private function textReply(string $text): array
    {
        return ['output' => [[
            'type' => 'message',
            'content' => [['type' => 'output_text', 'text' => $text]],
        ]]];
    }

    /**
     * Get the function result sent in the second request to OpenAI.
     *
     * @return array<string, mixed>
     */
    private function functionResult(): array
    {
        Http::assertSentCount(2);

        $input = Http::recorded()->last()[0]['input'];
        $call = $input[array_key_last($input) - 1];
        $output = $input[array_key_last($input)];

        $this->assertSame('function_call', $call['type']);
        $this->assertSame('function_call_output', $output['type']);
        $this->assertSame($call['call_id'], $output['call_id']);

        return json_decode($output['output'], true, flags: JSON_THROW_ON_ERROR);
    }
}
