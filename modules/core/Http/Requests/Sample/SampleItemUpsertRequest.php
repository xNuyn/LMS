<?php

namespace Modules\Core\Http\Requests\Sample;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\SampleItemPriority;
use Modules\Core\Enums\SampleItemStatus;
use Modules\Core\Models\SampleItem;
use Modules\Core\Support\CompanyContext;
use Modules\Core\Support\Conversion\ValueConverter;

class SampleItemUpsertRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $sampleItem = $this->route('sampleItem');
        $sampleItemId = $sampleItem instanceof SampleItem ? $sampleItem->id : null;
        $companyId = app(CompanyContext::class)->id();

        return [
            'sample_code' => [
                'required',
                'string',
                'max:40',
                'alpha_dash:ascii',
                Rule::unique('sample_items', 'sample_code')
                    ->where(fn ($query) => $query->where('company_id', $companyId))
                    ->ignore($sampleItemId),
            ],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(SampleItemStatus::values())],
            'priority' => ['required', Rule::in(SampleItemPriority::values())],
            'category' => ['required', Rule::in(['operations', 'knowledge', 'delivery', 'compliance'])],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'estimate_hours' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'is_public' => ['required', 'boolean'],
            'tags' => ['array', 'max:8'],
            'tags.*' => ['string', 'max:40'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sample_code' => str((string) $this->input('sample_code'))->upper()->replace(' ', '-')->toString(),
            'is_public' => $this->boolean('is_public'),
            'tags' => $this->normalizedTags(),
        ]);
    }

    /**
     * @return list<string>
     */
    private function normalizedTags(): array
    {
        $tagList = $this->input('tag_list', $this->input('tags', []));

        return ValueConverter::slugList($tagList);
    }
}
