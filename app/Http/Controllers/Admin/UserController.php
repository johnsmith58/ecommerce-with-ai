<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\Purchases\ListPurchases;
use App\Actions\Admin\Users\CreateUser;
use App\Actions\Admin\Users\DeleteUser;
use App\Actions\Admin\Users\ListUsers;
use App\Actions\Admin\Users\UpdateUser;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\User;
use App\Strategies\Sorting\SortOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class UserController
{
    public function index(Request $request, ListUsers $action): Response
    {
        $search = $request->string('q')->trim()->toString();

        $sort = SortOrder::tryFrom($request->string('sort')->toString()) ?? SortOrder::Newest;
        $users = $action->execute($search, $sort->strategy('id'));

        return Inertia::render('dashboard/users/index', ['users' => $users, 'search' => $search, 'sort' => $sort->value]);
    }

    public function create(): Response
    {
        return Inertia::render('dashboard/users/form', ['user' => null]);
    }

    public function store(SaveUserRequest $request, CreateUser $action): RedirectResponse
    {
        $user = $action->execute($request->validated());

        return to_route('dashboard.users.show', $user)->with('status', 'User created.');
    }

    public function show(User $user, Request $request, ListPurchases $purchases): Response
    {
        return Inertia::render('dashboard/users/show', compact('user') + $purchases->execute($request, $user->id));
    }

    public function edit(User $user): Response
    {
        return Inertia::render('dashboard/users/form', compact('user'));
    }

    public function update(SaveUserRequest $request, User $user, UpdateUser $action): RedirectResponse
    {
        $action->execute($user, $request->validated());

        return to_route('dashboard.users.show', $user)->with('status', 'User updated.');
    }

    public function destroy(User $user, DeleteUser $action): RedirectResponse
    {
        abort_if($user->is_admin, 403);
        $action->execute($user);

        return to_route('dashboard.users.index')->with('status', 'User deleted.');
    }
}
