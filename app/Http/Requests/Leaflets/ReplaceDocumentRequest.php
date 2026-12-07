<?php

namespace App\Http\Requests\Leaflets;

use Illuminate\Foundation\Http\FormRequest;

class ReplaceDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('replaceDocument', $this->route('leaflet'));
    }

    public function rules(): array
    {
        return [
            'document' => StoreLeafletRequest::documentRules(required: true),
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return (new StoreLeafletRequest)->messages() + [
            'confirm.accepted' => 'Please confirm that you understand the current QR code will stop working.',
        ];
    }
}
