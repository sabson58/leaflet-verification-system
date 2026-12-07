<?php

namespace App\Http\Requests\Leaflets;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared request for workflow actions that need a written reason
 * (reject, request correction, revoke, regenerate QR). Authorisation is
 * performed by the controller via the leaflet policy.
 */
class ReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'A reason is required for this action.',
            'reason.min' => 'Please give a meaningful reason (at least 10 characters).',
        ];
    }
}
