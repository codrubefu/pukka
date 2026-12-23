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
        'name' => $user->name,
        'password' => strongPassword(),
        'device_name' => 'tests',
    ])->assertOk()->assertJsonPath('token_type', 'Bearer');

    expect($user->tokens()->first())
        ->name->toBe('tests')
        ->expires_at->not->toBeNull();
});

test('login ignores case and surrounding spaces in the name', function () {
    User::factory()->create(['name' => 'Ana Popescu', 'password' => strongPassword()]);

    $this->postJson('/api/v1/auth/login', ['name' => ' ANA popescu ', 'password' => strongPassword()])
        ->assertOk()
        ->assertJsonPath('user.name', 'Ana Popescu');
});

test('login does not accept an email instead of the name', function () {
    $user = User::factory()->create(['password' => strongPassword()]);

    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => strongPassword()])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['name']);
});

test('wrong password and unknown name get the same error', function () {
    $user = User::factory()->create(['password' => strongPassword()]);

    $wrongPassword = $this->postJson('/api/v1/auth/login', ['name' => $user->name, 'password' => 'wrong-password-123']);
    $unknownName = $this->postJson('/api/v1/auth/login', ['name' => 'Nobody', 'password' => 'wrong-password-123']);

    $wrongPassword->assertUnprocessable();
    $unknownName->assertUnprocessable();
    expect($wrongPassword->json())->toEqual($unknownName->json());
});

test('login is rate limited after 5 attempts per minute', function () {
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/auth/login', ['name' => 'Ana Popescu', 'password' => 'wrong-password'])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', ['name' => 'Ana Popescu', 'password' => 'wrong-password'])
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

test('records when a token was last used at most once every 5 minutes', function () {
    $this->freezeSecond();
    $user = User::factory()->create();
    $token = $user->createToken('tests')->plainTextToken;
    $firstUse = now();

    $request = function () use ($token) {
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

        return PersonalAccessToken::sole()->last_used_at->toDateTimeString();
    };

    expect($request())->toBe($firstUse->toDateTimeString());

    $this->travel(4)->minutes();
    expect($request())->toBe($firstUse->toDateTimeString());

    $this->travel(2)->minutes();
    expect($request())->toBe(now()->toDateTimeString());
});

test('api responses carry security headers', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY');
});
