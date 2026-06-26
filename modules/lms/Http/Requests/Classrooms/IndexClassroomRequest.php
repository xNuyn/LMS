<?php

namespace Modules\LMS\Http\Requests\Classrooms;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\LMS\Enums\ClassroomStatus;

class IndexClassroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::LmsClassroomView->value) ?? false;
    }

    /**
     * @return array{q: string, status: string}
     */
    public function filters(): array
    {
        $status = $this->string('status')->toString();

        return [
            'q' => $this->string('q')->trim()->toString(),
            'status' => in_array($status, ClassroomStatus::values(), true) ? $status : 'all',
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
