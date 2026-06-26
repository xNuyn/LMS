<?php

namespace Modules\LMS\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Models\User;

class ShowStudentQuizAttemptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
