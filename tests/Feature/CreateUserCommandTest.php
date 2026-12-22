<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('it creates a user with a hashed password', function () {
    $this->artisan('user:create')
        ->expectsQuestion('Name', 'Ana Popescu')
        ->expectsQuestion('E-mail', ' Ana@Example.com ')
        ->expectsQuestion('Password', 'parola-sigura-2026')
        ->expectsQuestion('Confirm password', 'parola-sigura-2026')
        ->expectsOutput('User ana@example.com created.')
        ->assertSuccessful();

    $user = User::sole();

    expect($user->name)->toBe('Ana Popescu')
        ->and($user->email)->toBe('ana@example.com')
        ->and(Hash::check('parola-sigura-2026', $user->password))->toBeTrue();
});

test('it rejects invalid input', function (string $name, string $email, string $password, string $confirmation) {
    $this->artisan('user:create', ['--name' => $name, '--email' => $email])
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $confirmation)
        ->assertFailed();

    $this->assertDatabaseEmpty(User::class);
})->with([
    'empty name' => ['', 'ana@example.com', 'parola-sigura-2026', 'parola-sigura-2026'],
    'invalid email' => ['Ana', 'not-an-email', 'parola-sigura-2026', 'parola-sigura-2026'],
    'weak password' => ['Ana', 'ana@example.com', 'short', 'short'],
    'mismatched confirmation' => ['Ana', 'ana@example.com', 'parola-sigura-2026', 'alta-parola-2026'],
]);

test('it rejects a duplicate email regardless of case', function () {
    User::factory()->create(['email' => 'ana@example.com']);

    $this->artisan('user:create', ['--name' => 'Ana', '--email' => 'ANA@example.com'])
        ->expectsQuestion('Password', 'parola-sigura-2026')
        ->expectsQuestion('Confirm password', 'parola-sigura-2026')
        ->assertFailed();

    $this->assertDatabaseCount(User::class, 1);
});
