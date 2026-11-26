<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadSettingImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $limits = [
            'logo_path' => ['mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'favicon_path' => ['mimes:png,jpg,jpeg,webp', 'max:512', 'dimensions:max_width=512,max_height=512'],
            'hero_image_path' => ['mimes:png,jpg,jpeg,webp', 'max:3072', 'dimensions:max_width=5000,max_height=5000'],
        ][$this->route('key')] ?? [];

        return [
            'image' => array_merge(['required', 'file', 'image'], $limits),
        ];
    }

    public function attributes(): array
    {
        return ['image' => 'Gambar'];
    }
}