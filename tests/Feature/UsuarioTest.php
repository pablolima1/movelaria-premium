<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('public registration is disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Intruso',
        'email' => 'intruso@example.com',
        'password' => 'secret',
        'password_confirmation' => 'secret',
    ])->assertNotFound();

    expect(User::count())->toBe(0);
});

test('non-admin users cannot create accounts nor see the menu item', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/home')->assertOk()->assertDontSee('Novo usuário');
    $this->get('/usuarios/novo')->assertForbidden();
    $this->post('/usuarios', [
        'name' => 'Outro',
        'email' => 'outro@example.com',
        'password' => 'secret',
        'password_confirmation' => 'secret',
    ])->assertForbidden();

    expect(User::count())->toBe(1);
});

test('admins see the menu item and can create accounts', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)->get('/home')->assertOk()->assertSee('Novo usuário');
    $this->get('/usuarios/novo')->assertOk()->assertSee('Criar conta de acesso');

    $this->post('/usuarios', [
        'name' => 'Funcionário',
        'email' => 'func@example.com',
        'password' => 'secret',
        'password_confirmation' => 'secret',
        'is_admin' => '0',
    ])->assertRedirect('/usuarios/novo');

    $novo = User::where('email', 'func@example.com')->firstOrFail();
    expect($novo->is_admin)->toBeFalse()
        ->and(Hash::check('secret', $novo->password))->toBeTrue();

    // Continua logado como o administrador.
    $this->assertAuthenticatedAs($admin);
});

test('admin seeder creates a default administrator idempotently', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    $admin = User::sole();
    expect($admin->is_admin)->toBeTrue()
        ->and($admin->email)->toBe('admin@movelariapremium.com.br');
});
