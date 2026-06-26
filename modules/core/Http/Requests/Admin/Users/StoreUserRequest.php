<?php

namespace Modules\Core\Http\Requests\Admin\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\User;
use Modules\Core\Support\Users\AssignableGlobalRoles;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User
            && $user->can(Permission::UsersCreate->value)
            && $user->can(Permission::UsersAssignRoles->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $actor = $this->user();
        $assignableRoles = $actor instanceof User
            ? collect(app(AssignableGlobalRoles::class)->forActor($actor))->map->value->all()
            : [];
        $locales = array_keys((array) config('locales.supported', []));

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', 'string', Rule::in($assignableRoles)],
            'status' => ['required', 'string', Rule::in([
                UserStatus::Active->value,
                UserStatus::Invited->value,
                UserStatus::Suspended->value,
            ])],
            'privacy_level' => ['required', 'integer', 'min:1', 'max:5'],
            'preferred_locale' => ['required', 'string', Rule::in($locales)],
            'preferred_answer_language' => ['nullable', 'string', Rule::in($locales)],
        ];
    }

    public function role(): Role
    {
        return Role::from($this->string('role')->toString());
    }
}
