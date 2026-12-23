<?php

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * The ERP tables are not created by migrations. Recreate them with their real
 * column types; the test transaction rolls them back.
 */
beforeEach(function () {
    DB::statement('CREATE TABLE dbo.clsprod (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        den char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        activ bit DEFAULT 1 NULL,
        [data] datetime NULL,
        utilizator char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        idclasa numeric(18,0) IDENTITY(1,1) NOT NULL,
        CONSTRAINT PK_clsprod PRIMARY KEY (idclasa)
    )');

    DB::statement('CREATE TABLE dbo.grpprod (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        den char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        activ bit DEFAULT 1 NULL,
        [data] datetime NULL,
        utilizator char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        idgrupa numeric(18,0) IDENTITY(1,1) NOT NULL,
        prcom numeric(6,2) DEFAULT 0 NULL,
        stocafis bit DEFAULT 1 NULL,
        CONSTRAINT PK_grpprod PRIMARY KEY (idgrupa)
    )');

    DB::statement('CREATE TABLE dbo.clsgrp (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        idclasa char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        idgrupa char(3) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        [data] datetime NULL,
        utilizator char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        idleg numeric(18,0) IDENTITY(1,1) NOT NULL,
        CONSTRAINT PK_clsgrp PRIMARY KEY (idleg)
    )');
});

test('listing categories returns 401 without a token', function () {
    $this->getJson('/api/v1/categories')->assertUnauthorized();
});

test('lists categories by name, each with its own subcategories', function () {
    Sanctum::actingAs(User::factory()->create());

    $drinks = Category::factory()
        ->hasAttached(Subcategory::factory()->count(2)->sequence(['den' => 'VIN'], ['den' => 'BERE']), [], 'subcategories')
        ->create(['den' => 'BAUTURI']);
    $honey = Category::factory()
        ->hasAttached(Subcategory::factory(['den' => 'MIERE']), [], 'subcategories')
        ->create(['den' => 'APICOLA']);

    $response = $this->getJson('/api/v1/categories')->assertOk();

    expect($response->json('data'))->toBe([
        ['idclasa' => $honey->idclasa, 'den' => 'APICOLA', 'subcategorii' => [
            ['idgrupa' => Subcategory::where('den', 'MIERE')->sole()->idgrupa, 'den' => 'MIERE'],
        ]],
        ['idclasa' => $drinks->idclasa, 'den' => 'BAUTURI', 'subcategorii' => [
            ['idgrupa' => Subcategory::where('den', 'BERE')->sole()->idgrupa, 'den' => 'BERE'],
            ['idgrupa' => Subcategory::where('den', 'VIN')->sole()->idgrupa, 'den' => 'VIN'],
        ]],
    ]);
});

test('does not list inactive categories', function () {
    Sanctum::actingAs(User::factory()->create());

    $active = Category::factory()->create();
    Category::factory()->inactive()->create();

    $this->getJson('/api/v1/categories')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.idclasa', $active->idclasa);
});

test('returns an empty list for a category with only inactive subcategories', function () {
    Sanctum::actingAs(User::factory()->create());

    Category::factory()
        ->hasAttached(Subcategory::factory()->inactive(), [], 'subcategories')
        ->create();

    $this->getJson('/api/v1/categories')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.subcategorii', []);
});

test('paginates categories', function () {
    Sanctum::actingAs(User::factory()->create());

    Category::factory()->count(3)->sequence(['den' => 'A'], ['den' => 'B'], ['den' => 'C'])->create();

    $this->getJson('/api/v1/categories?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.den', 'C')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);
});

test('keeps per_page between 1 and 100', function (string $requested, int $applied) {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/categories?per_page={$requested}")
        ->assertOk()
        ->assertJsonPath('meta.per_page', $applied);
})->with([
    'above the maximum' => ['100000', 100],
    'zero' => ['0', 1],
    'not a number' => ['abc', 1],
]);

test('serves categories from the cache for at most 10 minutes', function () {
    Sanctum::actingAs(User::factory()->create());

    Category::factory()->create(['den' => 'A']);
    $this->getJson('/api/v1/categories')->assertJsonPath('data.*.den', ['A']);

    Category::factory()->create(['den' => 'B']);
    $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('data.*.den', ['A']);

    $this->travel(601)->seconds();

    $this->getJson('/api/v1/categories')->assertOk()->assertJsonPath('data.*.den', ['A', 'B']);
});
