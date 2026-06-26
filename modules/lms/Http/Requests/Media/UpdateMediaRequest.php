<?php

namespace Modules\LMS\Http\Requests\Media;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\LMS\Models\MediaAsset;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $asset = $this->route('asset');

        return $asset instanceof MediaAsset
            && ($this->user()?->can('update', $asset) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'asset_type' => ['required', Rule::in(['image', 'video', 'audio', 'document', 'other'])],
            'metadata_json' => ['nullable', 'array'],
        ];
    }
}
