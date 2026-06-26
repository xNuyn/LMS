<?php

namespace Modules\LMS\Http\Requests\Media;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;

class IndexMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can(Permission::LmsContentView->value) ?? false)
            || ($this->user()?->can(Permission::LmsMediaManage->value) ?? false);
    }

    /**
     * @return array{q: string, assetType: string}
     */
    public function filters(): array
    {
        $assetType = $this->string('asset_type')->toString();

        return [
            'q' => $this->string('q')->trim()->toString(),
            'assetType' => in_array($assetType, ['image', 'video', 'audio', 'document', 'other'], true) ? $assetType : 'all',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
