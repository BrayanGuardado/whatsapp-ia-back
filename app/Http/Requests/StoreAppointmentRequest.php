<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_name' => ['required', 'string', 'min:3', 'max:255'],
            'client_phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'status' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'client_name.required' => 'El nombre del cliente es obligatorio.',
            'client_name.string' => 'El nombre debe ser un texto.',
            'client_name.min' => 'El nombre debe contener al menos 3 caracteres.',
            'client_name.max' => 'El nombre no puede superar los 255 caracteres.',

            'client_phone.required' => 'El teléfono es obligatorio.',
            'client_phone.string' => 'El teléfono debe ser un texto.',
            'client_phone.regex' => 'El número de teléfono no es válido.',

            'service_id.required' => 'Debes seleccionar un servicio.',
            'service_id.integer' => 'El identificador del servicio no es válido.',
            'service_id.exists' => 'El servicio seleccionado no existe.',

            'status.prohibited' => 'No puedes establecer el estado de la cita.',
        ];
    }
}
