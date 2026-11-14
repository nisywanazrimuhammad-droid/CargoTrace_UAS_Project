<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'carrier_id' => ['sometimes', 'exists:carriers,id'],
            'origin_id' => ['sometimes', 'exists:locations,id'],
            'destination_id' => ['sometimes', 'exists:locations,id'],
            'cargo_type' => ['sometimes', 'string', 'max:50'],
            'weight' => ['sometimes', 'numeric', 'min:0.1'],
            'volume' => ['sometimes', 'numeric', 'min:0.01'],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival' => ['sometimes', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'group_scenario' => ['nullable', 'in:GROUP_A,GROUP_B,GROUP_C'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
