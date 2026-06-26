<?php

namespace Modules\LMS\Http\Requests\Media;

use Illuminate\Foundation\Http\FormRequest;
use Modules\LMS\Models\MediaAsset;

class DownloadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $asset = $this->route('asset');

        return $asset instanceof MediaAsset
            && ($this->user()?->can('view', $asset) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
