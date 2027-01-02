<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\ReceiptItem;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * The ERP tables are not created by migrations. Recreate the columns used here
 * with their real types; the test transaction rolls them back.
 */
beforeEach(function () {
    DB::statement("CREATE TABLE dbo.genprod (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        clasa char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        grupa char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        art char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        desc1 char(60) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        desc2 nvarchar(60) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        um nvarchar(3) COLLATE SQL_Latin1_General_CP1_CI_AS DEFAULT 'BUC' NULL,
        upc char(40) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        tax1 numeric(6,4) DEFAULT 0.24 NULL,
        tax2 numeric(6,4) DEFAULT 0 NULL,
        valuta nvarchar(3) COLLATE SQL_Latin1_General_CP1_CI_AS DEFAULT 'RON' NULL,
        stdcost numeric(11,2) NULL,
        tip nvarchar(30) COLLATE SQL_Latin1_General_CP1_CI_AS DEFAULT 'Produs Finit' NULL,
        activ bit DEFAULT 1 NULL,
        idprod numeric(18,0) IDENTITY(1,1) NOT NULL,
        webdesc nvarchar(500) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        CONSTRAINT PK_genprod PRIMARY KEY (idprod)
    )");

    DB::statement('CREATE TABLE dbo.pret (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        clasa char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        grupa char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        art char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        pret numeric(13,4) NULL,
        pretdesc char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        cf bit NULL,
        pretnir bit DEFAULT 0 NULL,
        [data] datetime NULL,
        compid char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        idpret numeric(18,0) IDENTITY(1,1) NOT NULL,
        CONSTRAINT PK_pret PRIMARY KEY (idpret)
    )');

    DB::statement('CREATE TABLE dbo.upc (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        clasa char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        grupa char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        art char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        upc char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        upcdesc nvarchar(60) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        [data] datetime NULL,
        compid char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        idupc numeric(18,0) IDENTITY(1,1) NOT NULL,
        codint bit DEFAULT 0 NULL,
        CONSTRAINT PK_upc PRIMARY KEY (idupc)
    )');

    DB::statement('CREATE TABLE dbo.detprod (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        clasa char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL,
        grupa char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL,
        art char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NOT NULL,
        gest int NOT NULL,
        dep int NULL,
        stoc numeric(10,3) DEFAULT 0 NULL,
        rezervat numeric(10,3) DEFAULT 0 NULL,
        iddetprod numeric(18,0) IDENTITY(1,1) NOT NULL,
        disponibil AS ([stoc]-[rezervat]),
        CONSTRAINT PK_detprod PRIMARY KEY (iddetprod)
    )');

    DB::statement('CREATE TABLE dbo.trzdetcf (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        nrbonf numeric(18,0) NULL,
        casa int NULL,
        art char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        cant numeric(10,3) NULL,
        [data] datetime NULL,
        idtrzf numeric(18,0) IDENTITY(1,1) NOT NULL,
        inchidzi bit DEFAULT 0 NULL,
        CONSTRAINT PK_trzdetcf PRIMARY KEY (idtrzf)
    )');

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
});

test('listing products returns 401 without a token', function () {
    $this->getJson('/api/v1/products')->assertUnauthorized();
});

test('lists a product with all its prices and without char padding', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create([
        'clasa' => 'INGHETATA',
        'grupa' => 'GILDO',
        'art' => 'TIRAMISU 500ML',
        'desc1' => 'Inghetata tiramisu',
        'desc2' => '   ',
        'upc' => null,
        'tax1' => 0,
        'tax2' => 0.11,
        'webdesc' => null,
    ]);
    $other = ProductPrice::factory()->forProduct($product)->create([
        'pret' => 48, 'pretdesc' => 'PROMO', 'pretnir' => false, 'data' => '2026-12-16 00:24:48',
    ]);
    $current = ProductPrice::factory()->forProduct($product)->create([
        'pret' => 0.5, 'pretdesc' => '', 'pretnir' => true, 'data' => null,
    ]);

    ProductStock::factory()->forProduct($product)->create(['stoc' => 12.5]);
    ProductBarcode::factory()->forProduct($product)->create(['upc' => '8003938009420']);

    $response = $this->getJson('/api/v1/products')->assertOk();

    expect($response->json('data'))->toBe([[
        'idprod' => $product->idprod,
        'clasa' => 'INGHETATA',
        'grupa' => 'GILDO',
        'art' => 'TIRAMISU 500ML',
        'desc1' => 'Inghetata tiramisu',
        'desc2' => '',
        'um' => 'BUC',
        'upc' => ['8003938009420'],
        'tax1' => '0.0000',
        'tax2' => '0.1100',
        'valuta' => 'RON',
        'tip' => 'Produs Finit',
        'activ' => true,
        'webdesc' => null,
        'stoc' => '12.500',
        'preturi' => [
            ['idpret' => $other->idpret, 'pret' => '48.0000', 'pretdesc' => 'PROMO', 'cf' => true, 'pretnir' => false, 'data' => '2026-12-16T00:24:48+00:00'],
            ['idpret' => $current->idpret, 'pret' => '0.5000', 'pretdesc' => '', 'cf' => true, 'pretnir' => true, 'data' => null],
        ],
    ]]);
});

test('lists a product without prices with an empty price list', function () {
    Sanctum::actingAs(User::factory()->create());

    Product::factory()->create();

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.preturi', []);
});

test('keeps prices apart for products that differ only by one key column', function (string $column) {
    Sanctum::actingAs(User::factory()->create());

    $key = ['clasa' => 'CLASA A', 'grupa' => 'GRUPA A', 'art' => 'ART A'];
    $first = Product::factory()->create($key);
    $second = Product::factory()->create([...$key, $column => 'ALTUL']);
    ProductPrice::factory()->forProduct($first)->create(['pret' => 10]);
    ProductPrice::factory()->forProduct($second)->create(['pret' => 20]);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.preturi.*.pret', ['10.0000'])
        ->assertJsonPath('data.1.preturi.*.pret', ['20.0000']);
})->with(['clasa', 'grupa', 'art']);

test('lists all EAN codes of a product, with those marked internal last', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create();
    ProductBarcode::factory()->forProduct($product)->internal()->create(['upc' => '4025089004240']);
    ProductBarcode::factory()->forProduct($product)->create(['upc' => '4001638581165']);
    ProductBarcode::factory()->forProduct($product)->create(['upc' => '4001638581158']);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.upc', ['4001638581165', '4001638581158', '4025089004240']);
});

test('lists a repeated EAN code once', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create();
    ProductBarcode::factory()->count(2)->forProduct($product)->create(['upc' => '4001638581158']);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.upc', ['4001638581158']);
});

test('lists only codes in an EAN format', function (?string $code, array $expected) {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create();
    ProductBarcode::factory()->forProduct($product)->create(['upc' => $code]);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.upc', $expected);
})->with([
    '8 digits' => ['42516194', ['42516194']],
    '12 digits with a leading zero' => ['040094909223', ['040094909223']],
    '14 digits' => ['14001638581155', ['14001638581155']],
    'leading tab' => ["\t4008471507925", ['4008471507925']],
    'short shop code' => ['191632', []],
    '9 digits' => ['140000410', []],
    'too long' => ['6591200121360696166', []],
    'not only digits' => ['.7770001', []],
    'null' => [null, []],
]);

test('lists a product without codes with an empty EAN list', function () {
    Sanctum::actingAs(User::factory()->create());

    Product::factory()->create();

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.upc', []);
});

test('keeps EAN codes apart for products that differ only by one key column', function (string $column) {
    Sanctum::actingAs(User::factory()->create());

    $key = ['clasa' => 'CLASA A', 'grupa' => 'GRUPA A', 'art' => 'ART A'];
    $first = Product::factory()->create($key);
    $second = Product::factory()->create([...$key, $column => 'ALTUL']);
    ProductBarcode::factory()->forProduct($first)->create(['upc' => '4001638581158']);
    ProductBarcode::factory()->forProduct($second)->create(['upc' => '4001638581165']);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.upc', ['4001638581158'])
        ->assertJsonPath('data.1.upc', ['4001638581165']);
})->with(['clasa', 'grupa', 'art']);

test('lists only the stock of the configured warehouse', function () {
    Sanctum::actingAs(User::factory()->create());
    config(['erp.stock_gest' => 4]);

    $product = Product::factory()->create();
    ProductStock::factory()->forProduct($product)->create(['gest' => 1, 'stoc' => 100]);
    ProductStock::factory()->forProduct($product)->create(['gest' => 4, 'stoc' => 7]);
    ProductStock::factory()->forProduct($product)->create(['gest' => 5, 'stoc' => 200]);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.stoc', '7.000');
});

test('lists zero stock for a product without a row in the shop warehouse', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create();
    ProductStock::factory()->forProduct($product)->create(['gest' => 3, 'stoc' => 20]);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.stoc', '0.000');
});

test('subtracts reservations from the stock and keeps negative values', function (float $stock, float $reserved, string $expected) {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create();
    ProductStock::factory()->forProduct($product)->create(['stoc' => $stock, 'rezervat' => $reserved]);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.0.stoc', $expected);
})->with([
    'reserved' => [10, 2.5, '7.500'],
    'negative' => [-3, 0, '-3.000'],
]);

test('subtracts the sales of unclosed registers from the stock on every product route', function () {
    Sanctum::actingAs(User::factory()->create());

    [$product, $other] = Product::factory()->count(2)->create();
    ProductStock::factory()->forProduct($product)->create(['stoc' => 20, 'rezervat' => 1]);
    ProductStock::factory()->forProduct($other)->create(['stoc' => 7]);
    ReceiptItem::factory()->forProduct($product)->create(['cant' => 2.5]);
    ReceiptItem::factory()->forProduct($product)->create(['cant' => 4, 'casa' => 2, 'data' => now()->subDays(5)]);
    ReceiptItem::factory()->forProduct($product)->create(['cant' => -1]);
    ReceiptItem::factory()->forProduct($product)->closed()->create(['cant' => 8]);

    $this->getJson('/api/v1/products')->assertOk()->assertJsonPath('data.*.stoc', ['13.500', '7.000']);
    $this->getJson("/api/v1/products/{$product->idprod}")->assertOk()->assertJsonPath('data.stoc', '13.500');
    $this->getJson("/api/v1/products/stock/{$product->idprod}")->assertOk()->assertExactJson(['data' => ['stoc' => '13.500']]);
});

test('lists a negative stock when the registers sold more than there is', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create();
    ProductStock::factory()->forProduct($product)->create(['stoc' => 1]);
    ReceiptItem::factory()->forProduct($product)->create(['cant' => 3]);

    $this->getJson('/api/v1/products')->assertOk()->assertJsonPath('data.0.stoc', '-2.000');
});

test('keeps stock apart for products that differ only by one key column', function (string $column) {
    Sanctum::actingAs(User::factory()->create());

    $key = ['clasa' => 'CLASA A', 'grupa' => 'GRUPA A', 'art' => 'ART A'];
    $first = Product::factory()->create($key);
    $second = Product::factory()->create([...$key, $column => 'ALTUL']);
    ProductStock::factory()->forProduct($first)->create(['stoc' => 10]);
    ProductStock::factory()->forProduct($second)->create(['stoc' => 20]);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonPath('data.*.stoc', ['10.000', '20.000']);
})->with(['clasa', 'grupa', 'art']);

test('does not list inactive products', function () {
    Sanctum::actingAs(User::factory()->create());

    $active = Product::factory()->create();
    Product::factory()->inactive()->create();

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.idprod', $active->idprod);
});

test('paginates by product, not by price', function () {
    Sanctum::actingAs(User::factory()->create());

    $products = Product::factory()->count(3)->create();
    $products->each(fn (Product $product) => ProductPrice::factory()->count(2)->forProduct($product)->create());

    $this->getJson('/api/v1/products?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.idprod', $products[2]->idprod)
        ->assertJsonCount(2, 'data.0.preturi')
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);
});

test('keeps per_page between 1 and 500', function (string $query, int $applied) {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/products{$query}")
        ->assertOk()
        ->assertJsonPath('meta.per_page', $applied);
})->with([
    'default' => ['', 15],
    'maximum' => ['?per_page=500', 500],
    'above the maximum' => ['?per_page=501', 500],
    'zero' => ['?per_page=0', 1],
    'not a number' => ['?per_page=abc', 1],
]);

test('filters products by class or group', function (string $filter) {
    Sanctum::actingAs(User::factory()->create());

    $category = Category::factory()->create(['den' => 'INGHETATA']);
    $subcategory = Subcategory::factory()->create(['den' => 'BIO NATURAL']);
    $match = Product::factory()->create(['clasa' => 'INGHETATA', 'grupa' => 'BIO NATURAL']);
    Product::factory()->create(['clasa' => 'BAUTURI', 'grupa' => 'VIN']);

    $value = [
        'idclasa' => $category->idclasa,
        'idgrupa' => $subcategory->idgrupa,
        'clasa' => 'INGHETATA',
        'grupa' => 'BIO NATURAL',
    ][$filter];

    $this->getJson('/api/v1/products?'.http_build_query([$filter => $value]))
        ->assertOk()
        ->assertJsonPath('data.*.idprod', [$match->idprod]);
})->with(['idclasa', 'idgrupa', 'clasa', 'grupa']);

test('the stock filter lists only products with more than 1 available in the shop warehouse', function () {
    Sanctum::actingAs(User::factory()->create());

    $key = ['clasa' => 'CLASA A', 'grupa' => 'GRUPA A', 'art' => 'ART A'];
    $match = Product::factory()->create($key);
    ProductStock::factory()->forProduct($match)->create(['stoc' => 1.001]);

    foreach (['clasa', 'grupa', 'art'] as $column) {
        Product::factory()->create([...$key, $column => 'ALTUL']);
    }

    [$exactlyOne, $reserved, $otherWarehouse] = Product::factory()->count(3)->create();
    ProductStock::factory()->forProduct($exactlyOne)->create(['stoc' => 1]);
    ProductStock::factory()->forProduct($reserved)->create(['stoc' => 10, 'rezervat' => 9]);
    ProductStock::factory()->forProduct($otherWarehouse)->create(['gest' => 3, 'stoc' => 20]);

    $this->getJson('/api/v1/products?stoc=1')
        ->assertOk()
        ->assertJsonPath('data.*.idprod', [$match->idprod])
        ->assertJsonPath('meta.total', 1);
});

test('the stock filter leaves out products sold down to 1 by unclosed registers', function () {
    Sanctum::actingAs(User::factory()->create());

    [$match, $soldOut] = Product::factory()->count(2)->create();

    foreach ([[$match, 3.999], [$soldOut, 4]] as [$product, $sold]) {
        ProductStock::factory()->forProduct($product)->create(['stoc' => 5]);
        ReceiptItem::factory()->forProduct($product)->create(['cant' => $sold]);
    }

    $this->getJson('/api/v1/products?stoc=1')
        ->assertOk()
        ->assertJsonPath('data.*.idprod', [$match->idprod])
        ->assertJsonPath('data.0.stoc', '1.001')
        ->assertJsonPath('meta.total', 1);
});

test('a stock filter of 0 lists products regardless of their stock', function () {
    Sanctum::actingAs(User::factory()->create());

    [$inStock, $withoutStock] = Product::factory()->count(2)->create();
    ProductStock::factory()->forProduct($inStock)->create(['stoc' => 5]);

    $this->getJson('/api/v1/products?stoc=0')
        ->assertOk()
        ->assertJsonPath('data.*.idprod', [$inStock->idprod, $withoutStock->idprod]);
});

test('combined filters only list products matching all of them', function () {
    Sanctum::actingAs(User::factory()->create());

    $category = Category::factory()->create(['den' => 'CLASA A']);
    $match = Product::factory()->create(['clasa' => 'CLASA A', 'grupa' => 'GRUPA A']);
    Product::factory()->create(['clasa' => 'CLASA A', 'grupa' => 'GRUPA B']);
    Product::factory()->create(['clasa' => 'CLASA B', 'grupa' => 'GRUPA A']);

    $this->getJson("/api/v1/products?idclasa={$category->idclasa}&grupa=GRUPA%20A")
        ->assertOk()
        ->assertJsonPath('data.*.idprod', [$match->idprod]);
});

test('an unknown class or group lists no products', function (string $query) {
    Sanctum::actingAs(User::factory()->create());

    Product::factory()->create();

    $this->getJson("/api/v1/products?{$query}")
        ->assertOk()
        ->assertJsonPath('data', []);
})->with(['idclasa=999999', 'idgrupa=999999', 'clasa=0', 'grupa=0']);

test('pagination counts only filtered products and keeps the filter in its links', function () {
    Sanctum::actingAs(User::factory()->create());

    Product::factory()->count(2)->create(['clasa' => 'CLASA A']);
    Product::factory()->create(['clasa' => 'CLASA B']);

    $response = $this->getJson('/api/v1/products?clasa=CLASA%20A&per_page=1')
        ->assertOk()
        ->assertJsonPath('meta.total', 2);

    parse_str(parse_url($response->json('links.next'), PHP_URL_QUERY), $next);

    expect($next)->toMatchArray(['clasa' => 'CLASA A', 'per_page' => '1', 'page' => '2']);
});

test('caches the total of each filter for a minute but lists products live', function () {
    Sanctum::actingAs(User::factory()->create());

    Product::factory()->create(['clasa' => 'CLASA A']);
    Product::factory()->create(['clasa' => 'CLASA B']);
    $this->getJson('/api/v1/products')->assertJsonPath('meta.total', 2);
    $this->getJson('/api/v1/products?clasa=CLASA%20A')->assertJsonPath('meta.total', 1);

    Product::factory()->create(['clasa' => 'CLASA A']);

    $this->getJson('/api/v1/products?clasa=CLASA%20A')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 1);

    $this->travel(61)->seconds();

    $this->getJson('/api/v1/products?clasa=CLASA%20A')->assertJsonPath('meta.total', 2);
});

test('pages through only the products in stock', function () {
    Sanctum::actingAs(User::factory()->create());

    [$first, $withoutStock, $second] = Product::factory()->count(3)->create();
    ProductStock::factory()->forProduct($first)->create(['stoc' => 5]);
    ProductStock::factory()->forProduct($second)->create(['stoc' => 7]);

    $this->getJson('/api/v1/products?stoc=1&per_page=1&page=2')
        ->assertOk()
        ->assertJsonPath('data.*.idprod', [$second->idprod])
        ->assertJsonPath('data.0.stoc', '7.000')
        ->assertJsonPath('meta.total', 2);
});

test('rejects invalid filters', function (string $filter, string $value) {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/products?'.http_build_query([$filter => $value]))
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors($filter);
})->with([
    'class id not a number' => ['idclasa', 'abc'],
    'class id too long' => ['idclasa', '1000000000000000000'],
    'group id not a number' => ['idgrupa', 'abc'],
    'group id too long' => ['idgrupa', '1000000000000000000'],
    'class name too long' => ['clasa', str_repeat('A', 31)],
    'group name too long' => ['grupa', str_repeat('A', 21)],
    'empty class id' => ['idclasa', ''],
    'empty class name' => ['clasa', ''],
    'stock not 1 or 0' => ['stoc', '2'],
    'empty stock' => ['stoc', ''],
]);

test('showing a product returns 401 without a token', function () {
    $this->getJson('/api/v1/products/1')->assertUnauthorized();
});

test('shows a single product with its prices, stock and EAN codes', function () {
    Sanctum::actingAs(User::factory()->create());

    [$other, $product] = Product::factory()->count(2)->create();
    ProductPrice::factory()->forProduct($other)->create(['pret' => 10]);
    ProductPrice::factory()->forProduct($product)->create(['pret' => 20]);
    ProductStock::factory()->forProduct($other)->create(['stoc' => 3]);
    ProductStock::factory()->forProduct($product)->create(['stoc' => 5]);
    ProductBarcode::factory()->forProduct($product)->create(['upc' => '4001638581158']);

    $this->getJson("/api/v1/products/{$product->idprod}")
        ->assertOk()
        ->assertJsonPath('data.idprod', $product->idprod)
        ->assertJsonPath('data.art', $product->art)
        ->assertJsonPath('data.stoc', '5.000')
        ->assertJsonPath('data.upc', ['4001638581158'])
        ->assertJsonPath('data.preturi.*.pret', ['20.0000']);
});

test('showing an inactive product returns 404', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->inactive()->create();

    $this->getJson("/api/v1/products/{$product->idprod}")->assertNotFound();
});

test('showing an unknown or malformed product id returns 404', function (string $id) {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/products/{$id}")->assertNotFound();
})->with([
    'unknown' => '999999',
    'not a number' => 'abc',
    'too long' => '1000000000000000000',
]);

test('showing the stock of a product returns 401 without a token', function () {
    $this->getJson('/api/v1/products/stock/1')->assertUnauthorized();
});

test('shows only the available shop stock of a product', function () {
    Sanctum::actingAs(User::factory()->create());

    [$other, $product] = Product::factory()->count(2)->create();
    ProductStock::factory()->forProduct($other)->create(['stoc' => 3]);
    ProductStock::factory()->forProduct($product)->create(['stoc' => 10, 'rezervat' => 2.5]);
    ProductStock::factory()->forProduct($product)->create(['gest' => 3, 'stoc' => 20]);

    $this->getJson("/api/v1/products/stock/{$product->idprod}")
        ->assertOk()
        ->assertExactJson(['data' => ['stoc' => '7.500']]);
});

test('shows zero stock for a product without a row in the shop warehouse', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->create();

    $this->getJson("/api/v1/products/stock/{$product->idprod}")
        ->assertOk()
        ->assertExactJson(['data' => ['stoc' => '0.000']]);
});

test('showing the stock of an inactive product returns 404', function () {
    Sanctum::actingAs(User::factory()->create());

    $product = Product::factory()->inactive()->create();

    $this->getJson("/api/v1/products/stock/{$product->idprod}")->assertNotFound();
});

test('showing the stock of an unknown or malformed product id returns 404', function (string $id) {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/products/stock/{$id}")->assertNotFound();
})->with([
    'unknown' => '999999',
    'not a number' => 'abc',
    'too long' => '1000000000000000000',
]);
