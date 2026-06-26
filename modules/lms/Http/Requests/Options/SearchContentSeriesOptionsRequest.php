<?php

namespace Modules\LMS\Http\Requests\Options;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Modules\LMS\Models\Quiz;

class SearchContentSeriesOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Quiz::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array{q: string, limit: int}
     */
    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'q' => Str::of((string) ($validated['q'] ?? ''))->squish()->toString(),
            'limit' => min((int) ($validated['limit'] ?? 20), 50),
        ];
    }
}
