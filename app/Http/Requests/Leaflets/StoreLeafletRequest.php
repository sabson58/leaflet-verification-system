<?php

namespace App\Http\Requests\Leaflets;

use App\Models\Leaflet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeafletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Leaflet::class);
    }

    public function rules(): array
    {
        return array_merge(self::detailRules(), [
            'document' => self::documentRules(required: true),
            'action' => ['nullable', Rule::in(['draft', 'submit'])],
        ]);
    }

    public static function detailRules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'leaflet_category_id' => ['required', 'integer', Rule::exists('leaflet_categories', 'id')->where('is_active', true)],
            'faculty' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:150'],
            'issuing_office' => ['required', 'string', 'max:150'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'document_is_public' => ['nullable', 'boolean'],
        ];
    }

    public static function documentRules(bool $required): array
    {
        $mimes = config('leaflets.document_mimes');

        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:'.implode(',', $mimes),
            'mimetypes:application/pdf,image/jpeg,image/png,image/webp',
            'max:'.config('leaflets.document_max_kb'),
        ];
    }

    public function messages(): array
    {
        return [
            'document.mimes' => 'The leaflet document must be a PDF, JPG, PNG or WEBP file.',
            'document.mimetypes' => 'The uploaded file content is not an accepted PDF or image.',
            'expiry_date.after_or_equal' => 'The expiry date cannot be earlier than the issue date.',
            'leaflet_category_id.exists' => 'Please choose an active category.',
        ];
    }

    public function attributes(): array
    {
        return ['leaflet_category_id' => 'category'];
    }

    public function validatedDetails(): array
    {
        $data = collect($this->validated())->only(array_keys(self::detailRules()))->all();
        $data['document_is_public'] = $this->boolean('document_is_public');

        return $data;
    }
}
