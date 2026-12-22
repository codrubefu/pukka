<?php

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('login');
});

function strongPassword(): string
{
    return 'parola-sigura-2026';
}

test('there is no public registration endpoint', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Ana Popescu',
        'email' => 'ana@example.com',
        'password' => strongPassword(),
        'password_confirmation' => strongPassword(),
    ])->assertNotFound();

    $this->assertDatabaseEmpty(User::class);
});

test('a user can log in with valid credentials', function () {
    $user = User::factory()->create(['password' => strongPassword()]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => strongPassword(),
        'device_name' => 'tests',
    ])->assertOk()->assertJsonPath('token_type', 'Bearer');

    expect($user->tokens()->first())
        ->name->toBe('tests')
        ->expires_at->not->toBeNull();
});

test('wrong password and unknown email get the same error', function () {
    $user = User::factory()->create(['password' => strongPassword()]);

    $wrongPassword = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-password-123']);
    $unknownEmail = $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password-123']);

    $wrongPassword->assertUnprocessable();
    $unknownEmail->assertUnprocessable();
    expect($wrongPassword->json())->toEqual($unknownEmail->json());
});

test('login is rate limited after 5 attempts per minute', function () {
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'wrong-password'])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'wrong-password'])
        ->assertTooManyRequests();
});

test('me returns the authenticated user', function () {
    $user = User::factory()->create();
    $token = $user->createToken('tests')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonMissingPath('data.password');
});

test('protected routes require a token', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->get('/api/v1/auth/me')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
});

test('an invalid token is rejected', function () {
    $this->withToken('1|not-a-real-token')->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('logout revokes the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('tests')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    expect(PersonalAccessToken::count())->toBe(0);

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('an expired token is rejected', function () {
    $user = User::factory()->create();
    $token = $user->createToken('tests', ['*'], now()->addMinutes(10))->plainTextToken;

    $this->travel(11)->minutes();

    $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('a token older than the configured lifetime is rejected', function () {
    $user = User::factory()->create();
    $token = $user->createToken('tests')->plainTextToken;

    $this->travel(config('sanctum.expiration') + 1)->minutes();

    $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('api responses carry security headers', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY');
});
