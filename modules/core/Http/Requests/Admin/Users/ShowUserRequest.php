<?php

namespace Modules\Core\Http\Requests\Admin\Users;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Models\User;

class ShowUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $targetUser = $this->route('user');

        return $targetUser instanceof User
            && ($this->user()?->can('view', $targetUser) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
