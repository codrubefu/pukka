<?php

use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('guests cannot access any product endpoint', function () {
    $product = Product::factory()->create();

    $this->getJson('/api/v1/products')->assertUnauthorized();
    $this->postJson('/api/v1/products', [])->assertUnauthorized();
    $this->getJson("/api/v1/products/{$product->id}")->assertUnauthorized();
    $this->putJson("/api/v1/products/{$product->id}", [])->assertUnauthorized();
    $this->deleteJson("/api/v1/products/{$product->id}")->assertUnauthorized();
});

describe('authenticated', function () {
    beforeEach(function () {
        Sanctum::actingAs(User::factory()->create());
    });

    test('lists products with pagination', function () {
        Product::factory()->count(20)->create();

        $this->getJson('/api/v1/products?per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 20);
    });

    test('per_page is capped at 100', function () {
        Product::factory()->count(3)->create();

        $this->getJson('/api/v1/products?per_page=100000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    });

    test('sorts by a whitelisted column', function () {
        Product::factory()->create(['name' => 'B', 'price' => 20]);
        Product::factory()->create(['name' => 'A', 'price' => 30]);
        Product::factory()->create(['name' => 'C', 'price' => 10]);

        $this->getJson('/api/v1/products?sort=-price')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'A')
            ->assertJsonPath('data.2.name', 'C');
    });

    test('an unknown sort column is ignored instead of reaching SQL', function () {
        Product::factory()->count(2)->create();

        $this->getJson('/api/v1/products?sort=name;DROP TABLE api.products--')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    });

    test('search matches LIKE wildcards literally', function () {
        Product::factory()->create(['name' => '100% Cotton']);
        Product::factory()->create(['name' => 'Polyester']);

        $this->getJson('/api/v1/products?q=%25')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', '100% Cotton');
    });

    test('creates a product', function () {
        $this->postJson('/api/v1/products', [
            'name' => 'Laptop Pro 14',
            'sku' => 'LAP-0014',
            'price' => 4999.9,
            'stock' => 12,
        ])->assertCreated()
            ->assertJsonPath('data.sku', 'LAP-0014')
            ->assertJsonPath('data.price', '4999.90');

        $this->assertDatabaseHas(Product::class, ['sku' => 'LAP-0014']);
    });

    test('ignores fields that are not allowed', function () {
        $this->postJson('/api/v1/products', [
            'id' => 999,
            'name' => 'Mouse',
            'sku' => 'MOU-1',
            'price' => 50,
        ])->assertCreated();

        expect(Product::where('sku', 'MOU-1')->value('id'))->not->toBe(999);
    });

    test('validates product input', function () {
        Product::factory()->create(['sku' => 'TAKEN']);

        $this->postJson('/api/v1/products', [
            'name' => '',
            'sku' => 'TAKEN',
            'price' => -1,
            'stock' => 'many',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'sku', 'price', 'stock']);
    });

    test('shows a product', function () {
        $product = Product::factory()->create();

        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id);
    });

    test('returns 404 as JSON for a missing product', function () {
        $this->getJson('/api/v1/products/999999')->assertNotFound()->assertJsonStructure(['message']);
    });

    test('updates a product partially', function () {
        $product = Product::factory()->create(['name' => 'Old', 'sku' => 'KEEP-1']);

        $this->putJson("/api/v1/products/{$product->id}", ['name' => 'New'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New')
            ->assertJsonPath('data.sku', 'KEEP-1');
    });

    test('update keeps its own sku unique check', function () {
        $product = Product::factory()->create(['sku' => 'MINE']);
        Product::factory()->create(['sku' => 'OTHER']);

        $this->putJson("/api/v1/products/{$product->id}", ['sku' => 'MINE'])->assertOk();
        $this->putJson("/api/v1/products/{$product->id}", ['sku' => 'OTHER'])
            ->assertUnprocessable()->assertJsonValidationErrors(['sku']);
    });

    test('deletes a product', function () {
        $product = Product::factory()->create();

        $this->deleteJson("/api/v1/products/{$product->id}")->assertNoContent();

        $this->assertModelMissing($product);
    });
});
