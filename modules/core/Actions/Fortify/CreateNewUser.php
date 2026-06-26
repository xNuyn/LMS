<?php

namespace Modules\Core\Actions\Fortify;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Modules\Core\Enums\Role;
use Modules\Core\Enums\UserStatus;
use Modules\Core\Models\User;
use Spatie\Permission\Models\Role as SpatieRole;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::query()->create([
                'name' => $input['name'],
                'email' => Str::lower($input['email']),
                'password' => $input['password'],
                'status' => UserStatus::Active,
            ]);

            SpatieRole::findOrCreate($this->defaultRole()->value);
            $user->assignRole($this->defaultRole()->value);

            return $user;
        });
    }

    private function defaultRole(): Role
    {
        $configuredRole = config('auth.registration.default_role', Role::Guest->value);

        return is_string($configuredRole)
            ? Role::tryFrom($configuredRole) ?? Role::Guest
            : Role::Guest;
    }
}
