<?php

namespace Modules\Core\Http\Requests\Admin\Users;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;

class IndexUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::UsersView->value) ?? false;
    }

    /**
     * @return array{q: string, status: string, role: string, locale: string}
     */
    public function filters(): array
    {
        $status = $this->string('status')->toString();
        $role = $this->string('role')->toString();
        $locale = $this->string('locale')->toString();
        $locales = array_keys((array) config('locales.supported', []));

        return [
            'q' => $this->string('q')->trim()->toString(),
            'status' => in_array($status, UserStatus::values(), true) ? $status : 'all',
            'role' => in_array($role, Role::values(), true) ? $role : 'all',
            'locale' => in_array($locale, $locales, true) ? $locale : 'all',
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
