<?php

namespace Modules\Core\Http\Requests\Admin\Users;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;

class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::UsersCreate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
