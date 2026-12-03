<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->orderBy('name')
            ->paginate(10);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create');
    }

    public function store(StoreUserRequest $request, UserManagementService $users): RedirectResponse
    {
        $this->authorize('create', User::class);

        $users->create($request->validated());

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', compact('user'));
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        UserManagementService $users,
    ): RedirectResponse {
        $this->authorize('update', $user);

        $users->update($request->user(), $user, $request->validated());

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function toggleStatus(
        Request $request,
        User $user,
        UserManagementService $users,
    ): RedirectResponse {
        $this->authorize('toggleStatus', $user);

        $users->toggleStatus($request->user(), $user);

        return redirect()
            ->route('users.index')
            ->with('success', 'Status pengguna berhasil diperbarui.');
    }
}
