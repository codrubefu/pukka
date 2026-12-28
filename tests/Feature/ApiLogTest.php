<?php

use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->logPath = sys_get_temp_dir().'/pukka-api-logs-'.uniqid();

    config(['logging.api' => ['enabled' => true, 'path' => $this->logPath, 'days' => 90]]);

    $this->travelTo('2026-12-28 14:30:00');
});

afterEach(function () {
    File::deleteDirectory($this->logPath);
    File::delete($this->logPath);
});

function apiLog(string $name): string
{
    $file = test()->logPath."/2026/12/28/{$name}.log";

    return is_file($file) ? file_get_contents($file) : '';
}

test('a successful call is written to the success log of the day, whatever the log level', function () {
    config(['logging.channels.single.level' => 'warning']);
    $user = Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/auth/me')->assertOk();

    expect(apiLog('success'))
        ->toContain('GET /api/v1/auth/me 200')
        ->toContain('"user_id":'.json_encode($user->id))
        ->toContain('"ip":"127.0.0.1"')
        ->not->toContain('"response"')
        ->and(apiLog('error'))->toBe('');
});

test('a failed call is written to the error log only', function (string $uri, int $status) {
    $this->getJson($uri)->assertStatus($status);

    expect(apiLog('error'))->toContain("GET {$uri} {$status}")
        ->and(apiLog('success'))->toBe('');
})->with([
    'no token' => ['/api/v1/auth/me', 401],
    'unknown route' => ['/api/v1/missing', 404],
]);

test('calls outside the api, preflights and calls made while disabled are not logged', function () {
    $this->get('/')->assertOk();
    $this->options('/api/v1/auth/me');

    config(['logging.api.enabled' => false]);
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();

    expect($this->logPath)->not->toBeDirectory();
});

test('the password and the issued token are never logged', function () {
    $user = User::factory()->create(['password' => 'parola-sigura-2026']);

    $token = $this->postJson('/api/v1/auth/login', ['name' => $user->name, 'password' => 'parola-sigura-2026'])
        ->assertOk()->json('access_token');
    $this->postJson('/api/v1/auth/login', ['name' => $user->name, 'password' => 'parola-gresita-2026'])
        ->assertUnprocessable();

    expect(apiLog('success'))->toContain('"password":"***"')
        ->not->toContain('parola-sigura-2026')
        ->not->toContain($token)
        ->and(apiLog('error'))->toContain('"password":"***"')
        ->not->toContain('parola-gresita-2026');
});

test('a rejected order shows the reason and hides personal data', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/orders', [
        'nrcmd' => 'WEB-1001',
        'client' => [
            'pj' => false, 'den' => 'Popescu', 'prenume' => null, 'cnpcui' => '2900101123456',
            'email' => 'ana@example.com', 'adresa1' => 'Str. Exemplu 1', 'oras' => 'Bucuresti',
        ],
        'camp_nou' => 'secret',
        'produse' => [['idprod' => 92964, 'cant' => 2, 'pret' => 18]],
    ])->assertUnprocessable();

    expect(apiLog('error'))
        ->toContain('"nrcmd":"WEB-1001"', '"idprod":92964', '"prenume":null', '"cnpcui":"***"', '"camp_nou":"***"')
        ->toContain('"errors":{', '"client.idjudet":[')
        ->not->toContain('Popescu')
        ->not->toContain('2900101123456')
        ->not->toContain('ana@example.com')
        ->not->toContain('Str. Exemplu 1')
        ->not->toContain('secret');
});

test('query parameters are masked like the body', function () {
    $this->getJson('/api/v1/auth/me?page=2&email=ana@example.com')->assertUnauthorized();

    expect(apiLog('error'))->toContain('"page":"2"', '"email":"***"')
        ->not->toContain('ana@example.com');
});

test('a server error logs the exception class but not its message', function () {
    Exceptions::fake();
    config(['app.debug' => true]);
    Route::get('/api/v1/boom', fn () => throw new LogicException('cnp 2900101123456'));

    $this->getJson('/api/v1/boom')->assertServerError();

    expect(apiLog('error'))->toContain('GET /api/v1/boom 500', 'LogicException', 'ApiLogTest.php:')
        ->not->toContain('2900101123456');
});

test('client input cannot add lines to the log', function () {
    $this->postJson('/api/v1/auth/login', ['name' => "Ana\n[2026-12-28 10:00:00] error.ERROR: fake"])
        ->assertUnprocessable();

    expect(substr_count(apiLog('error'), "\n"))->toBe(1);
});

test('oversized input is shortened', function () {
    $this->postJson('/api/v1/auth/login', [
        'name' => str_repeat('a', 5000),
        'produse' => array_fill(0, 3000, ['idprod' => 92964]),
    ])->assertUnprocessable();

    expect(strlen(apiLog('error')))->toBeGreaterThan(1000)->toBeLessThan(40000)
        ->and(apiLog('error'))->not->toContain(str_repeat('a', 300));
});

test('the client still gets the response when the log cannot be written', function () {
    Exceptions::fake();
    File::put($this->logPath, 'a file where the directory should be');
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/auth/me')->assertOk();

    Exceptions::assertReportedCount(1);
});

test('pruning removes only the days past the retention', function () {
    // 90 days before 2026-12-28 is 2026-09-29.
    foreach (['2025/01/05', '2026/09/28', '2026/09/29', '2026/12/28', 'other'] as $directory) {
        File::ensureDirectoryExists("{$this->logPath}/{$directory}");
        File::put("{$this->logPath}/{$directory}/error.log", 'x');
    }

    $this->artisan('api-logs:prune')->assertSuccessful();

    expect("{$this->logPath}/2025")->not->toBeDirectory()
        ->and("{$this->logPath}/2026/09/28")->not->toBeDirectory()
        ->and("{$this->logPath}/2026/09/29/error.log")->toBeFile()
        ->and("{$this->logPath}/2026/12/28/error.log")->toBeFile()
        ->and("{$this->logPath}/other/error.log")->toBeFile();
});

test('pruning keeps everything when the retention is 0', function () {
    config(['logging.api.days' => 0]);
    File::ensureDirectoryExists("{$this->logPath}/2020/01/01");

    $this->artisan('api-logs:prune')->assertSuccessful();

    expect("{$this->logPath}/2020/01/01")->toBeDirectory();
});
