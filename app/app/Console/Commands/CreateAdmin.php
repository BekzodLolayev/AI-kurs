<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Boshqaruv paneli uchun yangi administrator yaratadi';

    public function handle(): int
    {
        $name = text('Ism', required: 'Ismni kiriting.');
        $surname = text('Familiya');
        $email = Str::lower(trim(text('Email', validate: fn (string $value) => $this->problem(
            'email', Str::lower(trim($value)), ['required', 'email', 'max:255', 'unique:users,email'],
        ))));
        $password = password('Parol (kamida 8 belgi)', validate: fn (string $value) => $this->problem(
            'password', $value, ['required', 'string', 'min:8'],
        ));
        password('Parolni takrorlang', validate: fn (string $value) => $value === $password ? null : 'Parollar mos kelmadi.');

        $admin = new User(compact('name', 'surname', 'email', 'password'));
        $admin->role = UserRole::Admin;
        $admin->email_verified_at = now();
        $admin->save();

        $this->info('Administrator yaratildi. Panel: '.url('/admin'));

        return self::SUCCESS;
    }

    private function problem(string $field, string $value, array $rules): ?string
    {
        return Validator::make([$field => $value], [$field => $rules])->errors()->first($field) ?: null;
    }
}
