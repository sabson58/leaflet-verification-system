<?php

namespace App\Http\Requests\Leaflets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeafletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('leaflet'));
    }

    public function rules(): array
    {
        $rules = StoreLeafletRequest::detailRules();
        // Allow keeping a category that has since been deactivated.
        $current = $this->route('leaflet')->leaflet_category_id;
        $rules['leaflet_category_id'] = ['required', 'integer', Rule::exists('leaflet_categories', 'id')
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $current))];

        return array_merge($rules, [
            'document' => StoreLeafletRequest::documentRules(required: false),
            'action' => ['nullable', Rule::in(['draft', 'submit'])],
        ]);
    }

    public function messages(): array
    {
        return (new StoreLeafletRequest)->messages();
    }

    public function attributes(): array
    {
        return ['leaflet_category_id' => 'category'];
    }

    public function validatedDetails(): array
    {
        $data = collect($this->validated())->only(array_keys(StoreLeafletRequest::detailRules()))->all();
        $data['document_is_public'] = $this->boolean('document_is_public');

        return $data;
    }
}
