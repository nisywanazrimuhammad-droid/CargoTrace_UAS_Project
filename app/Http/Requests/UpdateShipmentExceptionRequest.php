<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:' . implode(',', ShipmentException::STATUSES)],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
