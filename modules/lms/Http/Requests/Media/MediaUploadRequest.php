<?php

namespace Modules\LMS\Http\Requests\Media;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Models\MediaAsset;

class MediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', MediaAsset::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:51200', 'mimes:jpg,jpeg,png,gif,webp,mp4,mp3,wav,pdf,txt,md,csv'],
            'title' => ['nullable', 'string', 'max:255'],
            'asset_type' => ['required', Rule::in(['image', 'video', 'audio', 'document', 'other'])],
            'metadata_json' => ['nullable', 'array'],
        ];
    }
}
