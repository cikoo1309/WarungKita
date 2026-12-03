<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('app:admin:create {--name= : Nama admin} {--email= : Email admin}')]
#[Description('Membuat akun admin pertama tanpa password default')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama admin');
        $email = strtolower((string) ($this->option('email') ?: $this->ask('Email admin')));
        $password = (string) $this->secret('Password (minimal 8 karakter)');
        $confirmation = (string) $this->secret('Konfirmasi password');

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $confirmation,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'confirmed', Password::min(8)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->info("Admin {$user->email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
