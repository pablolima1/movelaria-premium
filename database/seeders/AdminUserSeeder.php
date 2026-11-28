<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Usuário administrador padrão. Credenciais vêm do .env (ADMIN_EMAIL / ADMIN_PASSWORD).
     * Troque a senha após o primeiro acesso.
     */
    public function run(): void
    {
        $user = User::query()->firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@movelariapremium.com.br')]);

        if (! $user->exists) {
            $user->name = env('ADMIN_NAME', 'Administrador');
            $user->password = env('ADMIN_PASSWORD', 'admin123');
        }

        $user->forceFill(['is_admin' => true])->save();
    }
}
