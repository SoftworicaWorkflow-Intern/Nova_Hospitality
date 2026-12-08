<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($password) || mb_strlen($password) < 12) {
            throw new RuntimeException(
                'Set a valid ADMIN_EMAIL and an ADMIN_PASSWORD of at least 12 characters before seeding.'
            );
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Nova Hospitality Admin',
                'password' => $password,
                'is_admin' => true,
            ],
        );
    }
}
