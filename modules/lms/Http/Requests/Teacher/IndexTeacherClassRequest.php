<?php

namespace Modules\LMS\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;
use Modules\LMS\Enums\ClassroomStatus;

class IndexTeacherClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsReportTeacherView->value) ?? false;
    }

    /**
     * @return array{q: string, status: string, period: string, year: string}
     */
    public function filters(): array
    {
        $status = $this->string('status')->trim()->toString();
        $period = $this->string('period')->trim()->toString();
        $year = $this->string('year')->trim()->toString();

        return [
            'q' => $this->string('q')->trim()->toString(),
            'status' => in_array($status, ClassroomStatus::values(), true) ? $status : 'all',
            'period' => in_array($period, ['current', 'upcoming', 'ended', 'undated'], true) ? $period : 'all',
            'year' => preg_match('/^\d{4}$/', $year) === 1 ? $year : 'all',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(['all', 'current', 'upcoming', 'ended', 'undated'])],
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(array_merge(['all'], ClassroomStatus::values()))],
            'year' => ['nullable', 'regex:/^(all|\d{4})$/'],
        ];
    }
}
