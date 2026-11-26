<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWebsiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:60'],
            'site_tagline' => ['nullable', 'string', 'max:120'],
            'site_description' => ['nullable', 'string', 'max:300'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],

            'hero_title' => ['required', 'string', 'max:120'],
            'hero_subtitle' => ['nullable', 'string', 'max:400'],
            'hero_button_text' => ['nullable', 'string', 'max:40'],
            // Hanya path internal ("/...") atau URL http(s). Mencegah "javascript:" dan sejenisnya.
            'hero_button_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/(?!\/)\S*|https?:\/\/\S+)$/i'],

            'about_title' => ['nullable', 'string', 'max:120'],
            'about_description' => ['nullable', 'string', 'max:600'],
            'about_extra' => ['nullable', 'string', 'max:600'],

            'operations_title' => ['nullable', 'string', 'max:120'],
            'operations_description' => ['nullable', 'string', 'max:300'],

            'how_title' => ['nullable', 'string', 'max:120'],
            'how_description' => ['nullable', 'string', 'max:300'],
            'how_steps' => ['required', 'array', 'min:1', 'max:10'],
            'how_steps.*.title' => ['required', 'string', 'max:120'],
            'how_steps.*.description' => ['nullable', 'string', 'max:300'],

            'appearance_show_floating_symbols' => ['required', 'boolean'],
            'appearance_show_hero_preview' => ['required', 'boolean'],
            'appearance_hero_style' => ['required', Rule::in(['gradient', 'aurora'])],
            'appearance_section_tone' => ['required', Rule::in(['light', 'cyan', 'white'])],
        ];
    }
}