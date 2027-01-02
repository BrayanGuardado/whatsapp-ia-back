<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Facades\Validator;

class AppointmentService
{
    /**
     * Register an appointment requested through the chat.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function createFromChat(string $phone, array $arguments): array
    {
        $validator = Validator::make($arguments, [
            'client_name' => ['required', 'string', 'min:3', 'max:255'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
        ]);

        if ($validator->fails()) {
            return [
                'success' => false,
                'errors' => $validator->errors(),
            ];
        }

        $appointment = Appointment::create([
            ...$validator->validated(),
            'client_phone' => $phone,
        ]);

        return [
            'success' => true,
            'folio' => $appointment->id,
            'client_name' => $appointment->client_name,
            'service' => $appointment->service->name,
        ];
    }
}
