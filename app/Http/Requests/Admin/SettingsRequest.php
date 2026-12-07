<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    public function rules(): array
    {
        $hex = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return [
            'institution_name' => ['required', 'string', 'max:160'],
            'institution_short_name' => ['nullable', 'string', 'max:30'],
            'institution_address' => ['nullable', 'string', 'max:300'],
            'institution_email' => ['nullable', 'email', 'max:160'],
            'institution_phone' => ['nullable', 'string', 'max:40'],
            'institution_website' => ['nullable', 'url:http,https', 'max:200'],
            'portal_title' => ['required', 'string', 'max:160'],
            'portal_tagline' => ['nullable', 'string', 'max:300'],
            'primary_color' => $hex,
            'accent_color' => $hex,
            'reference_prefix' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+(\/[A-Za-z0-9]+)*$/'],
            'reference_padding' => ['required', 'integer', 'min:3', 'max:10'],
            'footer_text' => ['nullable', 'string', 'max:300'],
            'allow_self_approval' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=2000,max_height=2000'],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'reference_prefix.regex' => 'Use letters/numbers separated by slashes, e.g. UNI/LEAF or FPT/NOTICE.',
            'primary_color.regex' => 'Use a hex colour such as #0b2545.',
            'accent_color.regex' => 'Use a hex colour such as #0ea5e9.',
        ];
    }
}
