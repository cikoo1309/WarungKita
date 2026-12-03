<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function updatePassword(
        UpdatePasswordRequest $request,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);

        $activityLog->record(
            'user.password_updated',
            'Password akun diperbarui.',
            $user,
            $user,
        );

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
