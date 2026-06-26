<?php

namespace Modules\Core\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Core\Http\Controllers\Controller;
use Modules\Core\Http\Requests\Admin\Users\CreateUserRequest;
use Modules\Core\Http\Requests\Admin\Users\IndexUserRequest;
use Modules\Core\Http\Requests\Admin\Users\ShowUserRequest;
use Modules\Core\Http\Requests\Admin\Users\StoreUserRequest;
use Modules\Core\Http\Requests\Admin\Users\UpdateUserRequest;
use Modules\Core\Models\User;
use Modules\Core\Services\User\UserManagementMutationService;
use Modules\Core\Services\User\UserManagementPageService;

class UserController extends Controller
{
    public function index(IndexUserRequest $request, UserManagementPageService $users): Response
    {
        return Inertia::render('admin/users/index', $users->indexPage(
            actor: $this->user($request->user()),
            filters: $request->filters(),
        ));
    }

    public function create(CreateUserRequest $request, UserManagementPageService $users): Response
    {
        return Inertia::render('admin/users/create', $users->createPage(
            actor: $this->user($request->user()),
        ));
    }

    public function store(StoreUserRequest $request, UserManagementMutationService $users): RedirectResponse
    {
        $user = $users->create(
            actor: $this->user($request->user()),
            attributes: $request->validated(),
            role: $request->role(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('core::admin/users.flash.created', ['name' => $user->name]),
        ]);

        return to_route('admin.users.show', $user);
    }

    public function show(ShowUserRequest $request, User $user, UserManagementPageService $users): Response
    {
        return Inertia::render('admin/users/show', $users->showPage(
            actor: $this->user($request->user()),
            targetUser: $user,
        ));
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        UserManagementMutationService $users,
    ): RedirectResponse {
        $user = $users->update(
            targetUser: $user,
            actor: $this->user($request->user()),
            attributes: $request->validated(),
            role: $request->role(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('core::admin/users.flash.updated', ['name' => $user->name]),
        ]);

        return to_route('admin.users.show', $user);
    }

    private function user(mixed $user): User
    {
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
