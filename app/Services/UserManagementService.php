<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(private ActivityLogService $activityLog) {}

    /**
     * @param  array{name: string, email: string, role: string, password: string}  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $this->activityLog->record(
                'user.created',
                "Pengguna {$user->name} dibuat.",
                subject: $user,
                metadata: ['role' => $user->role->value],
            );

            return $user;
        });
    }

    /**
     * @param  array{name: string, email: string, role: string}  $data
     */
    public function update(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $newRole = UserRole::from($data['role']);

            if ($target->is($actor) && $target->role !== $newRole) {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak dapat mengubah role akun sendiri.',
                ]);
            }

            if (
                $target->role === UserRole::Admin
                && $target->is_active
                && $newRole !== UserRole::Admin
                && $this->activeAdminCount() <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'Minimal harus ada satu admin aktif.',
                ]);
            }

            $target->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $newRole,
            ]);

            $this->activityLog->record(
                'user.updated',
                "Pengguna {$target->name} diperbarui.",
                $actor,
                $target,
                ['role' => $target->role->value],
            );

            return $target->refresh();
        });
    }

    public function toggleStatus(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            if ($target->is($actor)) {
                throw ValidationException::withMessages([
                    'status' => 'Anda tidak dapat menonaktifkan akun sendiri.',
                ]);
            }

            if (
                $target->is_active
                && $target->role === UserRole::Admin
                && $this->activeAdminCount() <= 1
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Minimal harus ada satu admin aktif.',
                ]);
            }

            $target->update(['is_active' => ! $target->is_active]);

            if (! $target->is_active && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $target->getKey())->delete();
            }

            $action = $target->is_active ? 'user.activated' : 'user.deactivated';
            $description = $target->is_active
                ? "Pengguna {$target->name} diaktifkan."
                : "Pengguna {$target->name} dinonaktifkan.";

            $this->activityLog->record($action, $description, $actor, $target);

            return $target->refresh();
        });
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->count();
    }
}
