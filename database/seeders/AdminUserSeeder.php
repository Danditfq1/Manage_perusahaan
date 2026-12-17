<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use LogicException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->command) {
            throw new LogicException('Seeder admin ini perlu dijalankan melalui terminal interaktif.');
        }

        $role = Role::query()->where('key', Role::ADMIN)->first();

        if (! $role) {
            throw new LogicException('Role belum tersedia. Jalankan migrasi dan seeder utama sebelum membuat admin.');
        }

        $name = $this->command->ask('Nama admin');
        $email = strtolower((string) $this->command->ask('Email admin'));

        try {
            Validator::make(
                ['name' => $name, 'email' => $email],
                [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                ],
            )->validate();
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->command->error($message);
                }
            }

            throw $exception;
        }

        $password = $this->command->secret('Kata sandi admin (minimal 10 karakter)');
        $confirmation = $this->command->secret('Ulangi kata sandi admin');

        try {
            Validator::make(
                ['password' => $password],
                ['password' => ['required', 'string', Password::min(10)]],
            )->validate();
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->command->error($message);
                }
            }

            throw $exception;
        }

        if (! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->command->error('Kata sandi tidak sama.');

            throw ValidationException::withMessages([
                'password' => 'Konfirmasi kata sandi tidak sama.',
            ]);
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role_id' => $role->id,
        ]);

        $this->command->info('Akun admin berhasil dibuat. Kata sandi tidak ditampilkan.');
    }
}
