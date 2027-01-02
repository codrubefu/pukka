<?php

use App\Mail\NewOrderInvoice;
use App\Mail\OrderConfirmation;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ReceiptItem;
use App\Models\StockCost;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
        um nvarchar(3) COLLATE SQL_Latin1_General_CP1_CI_AS DEFAULT 'BUC' NULL,
        tax1 numeric(6,4) DEFAULT 0.24 NULL,
        tax2 numeric(6,4) DEFAULT 0 NULL,
        valuta nvarchar(3) COLLATE SQL_Latin1_General_CP1_CI_AS DEFAULT 'RON' NULL,
        tip nvarchar(30) COLLATE SQL_Latin1_General_CP1_CI_AS DEFAULT 'Produs Finit' NULL,
        activ bit DEFAULT 1 NULL,
        idprod numeric(18,0) IDENTITY(1,1) NOT NULL,
        CONSTRAINT PK_genprod PRIMARY KEY (idprod)
    )");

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

    DB::statement('CREATE TABLE dbo.stoccost (
        idfirma numeric(18,0) DEFAULT 1 NULL,
        clasa char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        grupa char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        art char(30) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        dep int NULL,
        gest int NULL,
        cantin numeric(10,3) NULL,
        cantout numeric(10,3) NULL,
        cantstoc AS ([cantin]-[cantout]),
        cost numeric(13,4) NULL,
        datacost datetime NULL,
        [data] datetime NULL,
        idstoccost numeric(18,0) IDENTITY(1,1) NOT NULL,
        CONSTRAINT PK_stoccost PRIMARY KEY (idstoccost)
    )');

    DB::statement('CREATE TABLE dbo.gest (
        nrgest int NULL,
        nrf numeric(18,0) DEFAULT 0 NULL,
        idgest numeric(18,0) IDENTITY(1,1) NOT NULL,
        CONSTRAINT PK_gest PRIMARY KEY (idgest)
    )');
    DB::table('dbo.gest')->insert([['nrgest' => 1, 'nrf' => 1698], ['nrgest' => 2, 'nrf' => 5]]);

    DB::statement('CREATE TABLE dbo.judet (
        idjudet numeric(18,0) IDENTITY(1,1) NOT NULL,
        codjudet nvarchar(5) NULL,
        den nvarchar(50) NULL,
        CONSTRAINT PK_judet PRIMARY KEY (idjudet)
    )');
    DB::table('dbo.judet')->insert([['codjudet' => '-', 'den' => '-'], ['codjudet' => 'RO-B', 'den' => 'Bucuresti-Sector1']]);

    DB::statement('CREATE TABLE dbo.client (
        idfirma numeric(18,0) DEFAULT 1 NULL, activ bit DEFAULT 1 NULL,
        cnpcui char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        den nvarchar(100) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        prenume char(60) NULL, adresa1 nvarchar(100) NULL, adresa2 nvarchar(100) NULL,
        oras char(40) NULL, judet char(20) NULL, tara numeric(18,0) NULL, reg char(20) NULL,
        cp char(10) NULL, tel char(20) NULL, fax char(20) NULL,
        email nvarchar(100) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        contact char(20) NULL, mobilcontact char(20) NULL, emailcontact char(40) NULL,
        dirgen char(40) NULL, teldg char(20) NULL, emaildg char(40) NULL,
        dircom char(20) NULL, teldc char(20) NULL, emaildc char(40) NULL,
        pj bit NULL, modp char(20) NULL, discount numeric(4,3) NULL, valuta char(3) NULL,
        nrc nvarchar(50) NULL, tax1 numeric(3,2) NULL, tax2 numeric(3,2) NULL, tax3 numeric(3,2) NULL,
        termenp int NULL, limcredit numeric(11,0) NULL, trsfact char(20) NULL, limba char(20) NULL,
        modlivrare char(20) NULL, comceruta bit NULL, scadenta int NULL, listapreturi char(20) NULL,
        soldcurent numeric(11,2) DEFAULT 0 NULL, bloccredit bit NULL, blocproforme bit NULL,
        blocfactura bit NULL, copii int NULL, emailfact bit NULL, emailfisacli bit NULL,
        formatfact char(40) NULL, formatproforma char(40) NULL, formatcotatie char(40) NULL,
        delegati bit NULL, agentiv bit NULL, contvanz1 char(20) NULL, contvanz2 char(20) NULL,
        contvanz3 char(20) NULL, datacreare datetime NULL, utilizator char(20) NULL, [data] datetime NULL,
        idcl numeric(18,0) IDENTITY(1,1) NOT NULL,
        cardid nvarchar(20) NULL, idpartener char(10) NULL, codtpd nvarchar(50) NULL,
        banca nvarchar(100) NULL, cont nvarchar(50) NULL,
        CONSTRAINT PK_client PRIMARY KEY (idcl)
    )');

    // Like the real audit trigger, this one inserts into another table with an identity.
    DB::statement('CREATE TABLE dbo.client_audit (change_id int IDENTITY(5000,1) NOT NULL, idcl numeric(18,0) NULL)');
    DB::unprepared('CREATE TRIGGER dbo.trg_client_audit ON dbo.client AFTER INSERT, UPDATE AS
        BEGIN SET NOCOUNT ON; INSERT INTO dbo.client_audit (idcl) SELECT idcl FROM inserted; END');

    DB::statement("CREATE TABLE dbo.trzfact (
        idfirma numeric(18,0) DEFAULT 1 NULL, nrfactfisc nvarchar(40) NULL, nrdep int NULL, nrgest int NULL,
        idcl numeric(18,0) NULL, stotalron numeric(11,2) NULL, tva numeric(11,2) NULL, cotatva int NULL,
        totalron numeric(11,2) NULL, sold numeric(11,2) NULL, itotalron numeric(11,2) DEFAULT 0 NULL,
        modp nvarchar(50) NULL, tipv char(3) NULL, nume nvarchar(75) NULL, cnp nvarchar(40) NULL,
        ciserie nvarchar(20) NULL, cinr nvarchar(30) NULL, cipol nvarchar(50) NULL, [auto] char(20) NULL,
        nrauto nvarchar(50) NULL, datafact datetime NULL, datascad datetime NULL, [data] datetime NULL,
        compid char(20) COLLATE SQL_Latin1_General_CP1_CI_AS NULL, nrfact numeric(18,0) IDENTITY(11698,1) NOT NULL,
        tip char(2) NULL, nrfactspec char(14) NULL, idpers numeric(18,0) NULL, costtot numeric(11,2) DEFAULT 0 NULL,
        avans bit DEFAULT 0 NULL, nrcmd nvarchar(50) COLLATE SQL_Latin1_General_CP1_CI_AS NULL,
        nrseg nvarchar(50) NULL, dataliv datetime NULL, adrliv nvarchar(100) NULL, com nvarchar(500) NULL,
        validat bit NULL, userlogin nvarchar(50) NULL, valuta char(3) DEFAULT 'RON' NULL,
        soldcl numeric(11,2) DEFAULT 0 NULL,
        CONSTRAINT PK_trzfact PRIMARY KEY (nrfact)
    )");

    DB::statement('CREATE TABLE dbo.trzdetfact (
        idfirma numeric(18,0) DEFAULT 1 NULL, nrfact numeric(18,0) NULL, idcl numeric(18,0) NULL,
        clasa char(30) NULL, grupa char(20) NULL, art char(30) NULL,
        cant numeric(10,3) NULL, cantf numeric(10,3) NULL, preturon numeric(13,4) NULL,
        redproc numeric(11,2) DEFAULT 0 NULL, valoare numeric(13,4) NULL, tva numeric(13,4) NULL,
        [data] datetime NULL, compid char(20) NULL, idtrzf numeric(18,0) IDENTITY(1,1) NOT NULL,
        preturondisc numeric(13,4) DEFAULT 0 NULL, upccl char(20) NULL, nrlot nvarchar(60) NULL,
        ruta nvarchar(100) NULL, com nvarchar(300) NULL, cotatva numeric(8,2) NULL,
        CONSTRAINT PK_trzdetfact PRIMARY KEY (idtrzf)
    )');

    DB::statement('CREATE TABLE dbo.company (
        idfirma numeric(18,0) NOT NULL, cnpcui nvarchar(50) NULL, den nvarchar(150) NULL, adresa1 nvarchar(150) NULL,
        oras nvarchar(50) NULL, judet nvarchar(50) NULL, tel nvarchar(50) NULL, email nvarchar(100) NULL,
        nrc nvarchar(50) NULL, capitalsoc nvarchar(20) NULL, banca1 nvarchar(50) NULL, iban1 nvarchar(50) NULL,
        adresa2 nvarchar(150) NULL, fax nvarchar(50) NULL, banca2 nvarchar(50) NULL, iban2 nvarchar(50) NULL,
        serie nvarchar(50) NULL, endfact1 nvarchar(1000) NULL,
        tvainc bit NULL, smtppass nvarchar(50) NULL,
        CONSTRAINT PK_company PRIMARY KEY (idfirma)
    )');
    DB::table('dbo.company')->insert([
        'idfirma' => 1, 'cnpcui' => 'RO99999999 ', 'den' => 'VÂNZĂTOR ȘI FIII SRL', 'adresa1' => 'Str. Magazinului 7',
        'oras' => 'BUCURESTI', 'judet' => 'Bucuresti-Sector5   ', 'nrc' => 'J40/1/2018', 'capitalsoc' => '200',
        'banca1' => 'BANCA TEST', 'iban1' => 'RO49TEST1234567812345678', 'tvainc' => false, 'smtppass' => 'secret',
        'adresa2' => 'Str. Punctului 9', 'serie' => 'TST', 'endfact1' => 'Certificat de TEST',
    ]);

    DB::statement('CREATE TABLE dbo.personal (
        idpersonal numeric(18,0) NOT NULL, nume varchar(60) NULL, prenume varchar(60) NULL, cnp varchar(60) NULL,
        CONSTRAINT PK_personal PRIMARY KEY (idpersonal)
    )');
    DB::table('dbo.personal')->insert(['idpersonal' => 8, 'nume' => 'Ionescu', 'prenume' => 'Maria', 'cnp' => '2000000000001']);

    // Like production: an order only stores its emails, the worker sends them.
    config(['queue.default' => 'database', 'erp.order_admin_emails' => ['admin1@example.com', 'admin2@example.com']]);
});

/**
 * A product with one stock layer per given quantity, oldest first, each costing 1 more than the last.
 *
 * @param  array<string, mixed>  $attributes
 */
function stockedProduct(array $layers = [10], array $attributes = []): Product
{
    $product = Product::factory()->create($attributes);
    ProductStock::factory()->forProduct($product)->create(['stoc' => array_sum($layers)]);

    foreach ($layers as $index => $quantity) {
        StockCost::factory()->forProduct($product)->create([
            'cantin' => $quantity,
            'cost' => 5 + $index,
            'datacost' => now()->subDays(30 - $index),
        ]);
    }

    return $product;
}

/**
 * @param  array<int, array<string, mixed>>  $items
 * @param  array<string, mixed>  $client
 * @return array<string, mixed>
 */
function orderPayload(array $items, array $client = []): array
{
    return [
        'nrcmd' => 'WEB-1001',
        'payment_method' => 'card',
        'client' => [
            'pj' => false,
            'den' => 'Popescu',
            'prenume' => 'Ana',
            'email' => 'ana@example.com',
            'adresa1' => 'Str. Exemplu 1',
            'oras' => 'Bucuresti',
            'idjudet' => 2,
            ...$client,
        ],
        'produse' => $items,
    ];
}

/**
 * @return array<string, mixed>
 */
function companyData(string $cui): array
{
    return ['pj' => true, 'den' => 'Exemplu SRL', 'prenume' => null, 'email' => null, 'cnpcui' => $cui];
}

function lastInvoiceNumber(): int
{
    return (int) DB::table('dbo.gest')->where('nrgest', 1)->value('nrf');
}

test('creating an order returns 401 without a token', function () {
    $this->postJson('/api/v1/orders', [])->assertUnauthorized();
});

test('registers a person and invoices the order', function () {
    $this->travelTo('2026-12-28 10:00:00');
    Sanctum::actingAs(User::factory()->create());

    $food = stockedProduct([10], ['clasa' => 'LACTATE', 'grupa' => 'IAURT', 'art' => 'SKYR BIO', 'tax1' => 0, 'tax2' => 0.11]);
    $other = stockedProduct([10], ['clasa' => 'SACOSA', 'grupa' => 'BIO', 'art' => 'SACOSA BIO', 'tax1' => 0.21, 'tax2' => 0]);

    $response = $this->postJson('/api/v1/orders', [
        ...orderPayload([
            ['idprod' => $food->idprod, 'cant' => 1.252, 'pret' => 18],
            ['idprod' => $other->idprod, 'cant' => 3, 'pret' => 1.65],
        ]),
        'adrliv' => 'Str. Livrare 2',
    ])->assertCreated();

    $client = Client::query()->sole();

    // 1.252 x 18 = 22.54 with 11% VAT; 3 x 1.65 = 4.95 with 21% VAT.
    expect($response->json('data'))->toBe([
        'nrfact' => 11698,
        'nrfactspec' => 'FA120260101699',
        'nrcmd' => 'WEB-1001',
        'idcl' => $client->idcl,
        'stotalron' => '24.40',
        'tva' => '3.09',
        'totalron' => '27.49',
        'produse' => [
            ['clasa' => 'LACTATE', 'grupa' => 'IAURT', 'art' => 'SKYR BIO', 'cant' => '1.252', 'preturon' => '16.2162', 'cotatva' => '0.11', 'valoare' => '20.31', 'tva' => '2.23'],
            ['clasa' => 'SACOSA', 'grupa' => 'BIO', 'art' => 'SACOSA BIO', 'cant' => '3.000', 'preturon' => '1.3636', 'cotatva' => '0.21', 'valoare' => '4.09', 'tva' => '0.86'],
        ],
    ]);

    $this->assertDatabaseHas('dbo.client', [
        'idcl' => $client->idcl, 'pj' => false, 'den' => 'Popescu', 'prenume' => 'Ana', 'email' => 'ana@example.com',
        'cnpcui' => '0000000000000', 'judet' => '2', 'activ' => true, 'soldcurent' => 27.49,
    ]);
    $this->assertDatabaseHas('dbo.trzfact', [
        'nrfact' => 11698, 'idcl' => $client->idcl, 'compid' => 'Casa1', 'nrgest' => 1, 'tip' => 'CP', 'idpers' => 8,
        'sold' => 27.49, 'itotalron' => 0, 'soldcl' => 0, 'costtot' => 21.26, 'adrliv' => 'Str. Livrare 2',
    ]);
    $this->assertDatabaseHas('dbo.trzdetfact', ['nrfact' => 11698, 'idcl' => $client->idcl, 'art' => 'SKYR BIO']);
    expect(lastInvoiceNumber())->toBe(1699);
});

test('registers a company with its tax number', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();

    $this->postJson('/api/v1/orders', orderPayload(
        [['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]],
        [...companyData('ro 12345678'), 'nrc' => 'J40/1/2020'],
    ))->assertCreated();

    $this->assertDatabaseHas('dbo.client', ['pj' => true, 'den' => 'Exemplu SRL', 'cnpcui' => 'RO12345678', 'nrc' => 'J40/1/2020']);
});

test('updates a company whichever way its tax number is written', function (string $stored, string $sent) {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $client = Client::factory()->company()->create(['cnpcui' => $stored, 'den' => 'Nume vechi', 'soldcurent' => 100]);

    $this->postJson('/api/v1/orders', orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]], companyData($sent)))
        ->assertCreated()
        ->assertJsonPath('data.idcl', $client->idcl);

    $this->assertDatabaseCount('dbo.client', 1);
    $this->assertDatabaseHas('dbo.client', ['den' => 'Exemplu SRL', 'cnpcui' => $stored, 'soldcurent' => 110]);
    $this->assertDatabaseHas('dbo.trzfact', ['soldcl' => 100]);
})->with([
    'same' => ['RO12345678', 'RO12345678'],
    'stored without RO' => ['12345678', 'RO12345678'],
    'stored with RO' => ['RO12345678', '12345678'],
    'stored with a space' => ['RO 12345678', '12345678'],
]);

test('updates a person by email but never a company with that email', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $company = Client::factory()->company()->create(['email' => 'ana@example.com', 'den' => 'Firma SRL']);
    $person = Client::factory()->create(['email' => 'ANA@example.com', 'den' => 'Nume vechi']);

    $this->postJson('/api/v1/orders', orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]))
        ->assertCreated()
        ->assertJsonPath('data.idcl', $person->idcl);

    $this->assertDatabaseHas('dbo.client', ['idcl' => $person->idcl, 'den' => 'Popescu']);
    $this->assertDatabaseHas('dbo.client', ['idcl' => $company->idcl, 'den' => 'Firma SRL']);
});

test('an existing client gets the details from the order and keeps its ERP settings', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $client = Client::factory()->create([
        'email' => 'ana@example.com', 'den' => 'Nume vechi', 'prenume' => 'Vechi', 'tel' => '0711111111', 'adresa1' => 'Str. Veche 9',
        'oras' => 'Iasi', 'judet' => '1', 'cp' => '700000', 'discount' => 0.1, 'termenp' => 30, 'utilizator' => 'CASA1',
    ]);

    $this->postJson('/api/v1/orders', orderPayload(
        [['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]],
        ['tel' => '0700000000', 'cp' => '010101', 'nrc' => 'F40/1/2020', 'cnpcui' => '2900101123456'],
    ))->assertCreated();

    $this->assertDatabaseCount('dbo.client', 1);
    $this->assertDatabaseHas('dbo.client', [
        'idcl' => $client->idcl, 'den' => 'Popescu', 'prenume' => 'Ana', 'tel' => '0700000000', 'adresa1' => 'Str. Exemplu 1',
        'oras' => 'Bucuresti', 'judet' => '2', 'cp' => '010101', 'nrc' => 'F40/1/2020', 'cnpcui' => '2900101123456',
        'discount' => 0.1, 'termenp' => 30, 'utilizator' => 'CASA1',
    ]);
});

test('an existing client keeps the details that the order leaves out', function (array $stored, array $sent) {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $stored = [...$stored, 'tel' => '0711111111', 'cp' => '700000', 'nrc' => 'J22/1/2010'];
    $client = Client::factory()->create($stored);

    $this->postJson('/api/v1/orders', orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]], $sent))
        ->assertCreated()
        ->assertJsonPath('data.idcl', $client->idcl);

    $this->assertDatabaseHas('dbo.client', ['idcl' => $client->idcl, ...$stored]);
})->with([
    'person, fields missing' => [['email' => 'ana@example.com', 'cnpcui' => '2900101123456'], []],
    'person, fields empty' => [
        ['email' => 'ana@example.com', 'cnpcui' => '2900101123456'],
        ['tel' => '', 'cp' => null, 'nrc' => '', 'cnpcui' => null],
    ],
    'person, placeholder CNP' => [['email' => 'ana@example.com', 'cnpcui' => '2900101123456'], ['cnpcui' => Client::NO_CNP]],
    'company without email' => [['pj' => true, 'email' => 'firma@example.com', 'cnpcui' => 'RO12345678'], companyData('RO12345678')],
]);

test('takes the stock from the oldest layers of the shop warehouse and adds up their cost', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct([2, 3, 4]);
    ProductStock::factory()->forProduct($product)->create(['gest' => 3, 'stoc' => 50]);
    StockCost::factory()->forProduct($product)->create(['gest' => 3, 'cantin' => 50, 'datacost' => now()->subYear()]);

    // The same product on two lines counts as 4 in total: 2 x 5 + 2 x 6 = 22.
    $this->postJson('/api/v1/orders', orderPayload([
        ['idprod' => $product->idprod, 'cant' => 2.5, 'pret' => 10],
        ['idprod' => $product->idprod, 'cant' => 1.5, 'pret' => 9],
    ]))->assertCreated();

    expect(StockCost::query()->orderBy('idstoccost')->get()->map->only(['cantout', 'cantstoc'])->all())->toBe([
        ['cantout' => '2.000', 'cantstoc' => '0.000'],
        ['cantout' => '2.000', 'cantstoc' => '1.000'],
        ['cantout' => '0.000', 'cantstoc' => '4.000'],
        ['cantout' => '0.000', 'cantstoc' => '50.000'],
    ]);
    $this->assertDatabaseHas('dbo.detprod', ['gest' => 1, 'stoc' => 5]);
    $this->assertDatabaseHas('dbo.detprod', ['gest' => 3, 'stoc' => 50]);
    $this->assertDatabaseHas('dbo.trzfact', ['costtot' => 22]);
});

test('an order without enough stock writes nothing and uses no invoice number', function (Closure $arrange) {
    Sanctum::actingAs(User::factory()->create());
    $available = stockedProduct();
    $short = $arrange();

    $this->postJson('/api/v1/orders', orderPayload([
        ['idprod' => $available->idprod, 'cant' => 1, 'pret' => 10],
        ['idprod' => $short->idprod, 'cant' => 5, 'pret' => 10],
    ]))->assertUnprocessable()->assertOnlyJsonValidationErrors('produse.1.cant');

    $this->assertDatabaseEmpty('dbo.client');
    $this->assertDatabaseEmpty('dbo.trzfact');
    $this->assertDatabaseEmpty('dbo.trzdetfact');
    $this->assertDatabaseHas('dbo.detprod', ['art' => $available->art, 'stoc' => 10]);
    expect(lastInvoiceNumber())->toBe(1698);
})->with([
    'too little stock' => [fn () => stockedProduct([4.999])],
    'partly reserved' => [function () {
        $product = stockedProduct([10]);
        ProductStock::query()->where('art', $product->art)->update(['rezervat' => 6]);

        return $product;
    }],
    'sold by unclosed registers' => [function () {
        $product = stockedProduct([10]);
        ReceiptItem::factory()->forProduct($product)->count(2)->create(['cant' => 3]);

        return $product;
    }],
    'no stock row' => [fn () => Product::factory()->create()],
    'layers below the stock' => [function () {
        $product = stockedProduct([10]);
        StockCost::query()->where('art', $product->art)->update(['cantin' => 4]);

        return $product;
    }],
]);

test('an order can take all that unclosed registers left and writes off only its own quantity', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct([10]);
    ReceiptItem::factory()->forProduct($product)->create(['cant' => 6]);
    ReceiptItem::factory()->forProduct($product)->closed()->create(['cant' => 9]);

    $this->postJson('/api/v1/orders', orderPayload([
        ['idprod' => $product->idprod, 'cant' => 4, 'pret' => 10],
    ]))->assertCreated();

    $this->assertDatabaseHas('dbo.detprod', ['art' => $product->art, 'stoc' => 6]);
});

test('rejects unknown and inactive products', function () {
    Sanctum::actingAs(User::factory()->create());
    $inactive = Product::factory()->inactive()->create();
    Client::factory()->create(['email' => 'ana@example.com', 'den' => 'Nume vechi']);

    $this->postJson('/api/v1/orders', orderPayload([
        ['idprod' => $inactive->idprod, 'cant' => 1, 'pret' => 10],
        ['idprod' => 999999, 'cant' => 1, 'pret' => 10],
    ]))->assertUnprocessable()->assertOnlyJsonValidationErrors(['produse.0.idprod', 'produse.1.idprod']);

    $this->assertDatabaseHas('dbo.client', ['den' => 'Nume vechi']);
});

test('sending the same order number again returns the first invoice', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $payload = orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]);

    $first = $this->postJson('/api/v1/orders', $payload)->assertCreated();
    $payload['client']['den'] = 'Alt nume';
    $second = $this->postJson('/api/v1/orders', $payload)->assertOk();

    $this->assertDatabaseHas('dbo.client', ['den' => 'Popescu']);
    expect($second->json())->toBe($first->json())
        ->and(lastInvoiceNumber())->toBe(1699);
    $this->assertDatabaseCount('dbo.trzfact', 1);
    $this->assertDatabaseHas('dbo.detprod', ['stoc' => 9]);
});

test('numbers different orders one after the other', function () {
    $this->travelTo('2026-12-28 10:00:00');
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $payload = orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]);

    $this->postJson('/api/v1/orders', $payload)->assertCreated();
    $this->postJson('/api/v1/orders', [...$payload, 'nrcmd' => 'WEB-1002'])->assertCreated();

    expect(Invoice::query()->orderBy('nrfact')->pluck('nrfactspec')->all())->toBe(['FA120260101699', 'FA120260101700']);
});

test('rejects invalid input', function (string $field, mixed $value) {
    Sanctum::actingAs(User::factory()->create());
    $payload = orderPayload([['idprod' => 1, 'cant' => 1, 'pret' => 10]]);
    data_set($payload, $field, $value);

    $this->postJson('/api/v1/orders', $payload)->assertUnprocessable()->assertOnlyJsonValidationErrors($field);
    $this->assertDatabaseEmpty('dbo.trzfact');
})->with([
    'no order number' => ['nrcmd', null],
    'order number too long' => ['nrcmd', str_repeat('A', 51)],
    'no payment method' => ['payment_method', null],
    'unknown payment method' => ['payment_method', 'cash'],
    'no products' => ['produse', []],
    'person without email' => ['client.email', null],
    'person without first name' => ['client.prenume', null],
    'CNP of the wrong length' => ['client.cnpcui', '123'],
    'unknown county' => ['client.idjudet', 999],
    'name too long' => ['client.den', str_repeat('A', 101)],
    'zero quantity' => ['produse.0.cant', 0],
    'quantity with 4 decimals' => ['produse.0.cant', 1.2345],
    'negative price' => ['produse.0.pret', -1],
    'price with 3 decimals' => ['produse.0.pret', 1.234],
    'delivery address too long' => ['adrliv', str_repeat('A', 101)],
]);

test('accepts every payment method', function (string $method) {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();

    $this->postJson('/api/v1/orders', [
        ...orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]),
        'payment_method' => $method,
    ])->assertCreated();
})->with(['card', 'payment_on_delivery', 'on_shop']);

test('an in-shop order is answered with its totals but writes nothing to the ERP', function () {
    Mail::fake();
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct([10], ['clasa' => 'LACTATE', 'grupa' => 'IAURT', 'art' => 'SKYR BIO', 'tax1' => 0, 'tax2' => 0.11]);

    $response = $this->postJson('/api/v1/orders', [
        ...orderPayload([['idprod' => $product->idprod, 'cant' => 1.252, 'pret' => 18]]),
        'payment_method' => 'on_shop',
    ])->assertCreated();

    expect($response->json('data'))->toBe([
        'nrfact' => null,
        'nrfactspec' => null,
        'nrcmd' => 'WEB-1001',
        'idcl' => null,
        'stotalron' => '20.31',
        'tva' => '2.23',
        'totalron' => '22.54',
        'produse' => [
            ['clasa' => 'LACTATE', 'grupa' => 'IAURT', 'art' => 'SKYR BIO', 'cant' => '1.252', 'preturon' => '16.2162', 'cotatva' => '0.11', 'valoare' => '20.31', 'tva' => '2.23'],
        ],
    ]);

    $this->assertDatabaseEmpty('dbo.client');
    $this->assertDatabaseEmpty('dbo.trzfact');
    $this->assertDatabaseEmpty('dbo.trzdetfact');
    $this->assertDatabaseHas('dbo.detprod', ['art' => 'SKYR BIO', 'stoc' => 10]);
    $this->assertDatabaseHas('dbo.stoccost', ['art' => 'SKYR BIO', 'cantstoc' => 10]);
    expect(lastInvoiceNumber())->toBe(1698);
});

test('the worker sends an in-shop order to the client and to all admins without an invoice', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct([10], ['art' => 'SKYR BIO', 'um' => 'KGR']);

    $this->postJson('/api/v1/orders', [
        ...orderPayload([['idprod' => $product->idprod, 'cant' => 1.252, 'pret' => 18]], ['tel' => '0700000000']),
        'payment_method' => 'on_shop',
    ])->assertCreated();
    $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

    $this->assertDatabaseEmpty('dbo.api_failed_jobs');
    $emails = Mail::mailer()->getSymfonyTransport()->messages()->map(fn ($message) => $message->getOriginalMessage());

    expect($emails->map(fn ($email) => array_map(fn ($address) => $address->getAddress(), $email->getTo()))->all())
        ->toBe([['ana@example.com'], ['admin1@example.com', 'admin2@example.com']])
        ->and($emails[1]->getHtmlBody())->toContain('0700000000');

    foreach ($emails as $email) {
        expect($email->getAttachments())->toBeEmpty()
            ->and($email->getHtmlBody())
            ->toContain('Ana Popescu', 'WEB-1001', 'SKYR BIO', '1,252 KGR', '22,54', 'VÂNZĂTOR ȘI FIII SRL')
            ->not->toContain('Factura');
    }
});

test('an in-shop order emails a known company at its ERP address and leaves it unchanged', function () {
    Mail::fake();
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $client = Client::factory()->company()->create(['cnpcui' => 'RO12345678', 'email' => 'firma@example.com', 'den' => 'Nume vechi', 'soldcurent' => 5]);

    $this->postJson('/api/v1/orders', [
        ...orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]], companyData('RO12345678')),
        'payment_method' => 'on_shop',
    ])->assertCreated()->assertJsonPath('data.idcl', $client->idcl);

    Mail::assertQueued(OrderConfirmation::class, fn (OrderConfirmation $mail) => $mail->hasTo('firma@example.com'));
    $this->assertDatabaseHas('dbo.client', ['idcl' => $client->idcl, 'den' => 'Nume vechi', 'soldcurent' => 5]);
});

test('an in-shop order without enough stock is rejected and not emailed', function () {
    Mail::fake();
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct([10]);
    ReceiptItem::factory()->forProduct($product)->create(['cant' => 6]);

    $this->postJson('/api/v1/orders', [
        ...orderPayload([
            ['idprod' => $product->idprod, 'cant' => 3, 'pret' => 10],
            ['idprod' => $product->idprod, 'cant' => 2, 'pret' => 10],
        ]),
        'payment_method' => 'on_shop',
    ])->assertUnprocessable()->assertOnlyJsonValidationErrors(['produse.0.cant', 'produse.1.cant']);

    Mail::assertNothingQueued();
});

test('a company needs a tax number containing digits', function (?string $cui) {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/orders', orderPayload(
        [['idprod' => 1, 'cant' => 1, 'pret' => 10]],
        [...companyData('RO1'), 'cnpcui' => $cui],
    ))->assertUnprocessable()->assertOnlyJsonValidationErrors('client.cnpcui');
})->with(['missing' => null, 'only the prefix' => 'RO']);

test('the worker sends a new order to the client and to all admins with the invoice as PDF', function () {
    $this->travelTo('2026-12-28 10:00:00');
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();

    $this->postJson('/api/v1/orders', orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]))->assertCreated();
    $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

    $emails = Mail::mailer()->getSymfonyTransport()->messages()->map(fn ($message) => $message->getOriginalMessage());

    expect($emails->map(fn ($email) => array_map(fn ($address) => $address->getAddress(), $email->getTo()))->all())
        ->toBe([['ana@example.com'], ['admin1@example.com', 'admin2@example.com']]);

    foreach ($emails as $email) {
        expect($email->getAttachments())->toHaveCount(1)
            ->and($email->getAttachments()[0]->getFilename())->toBe('FA120260101699.pdf')
            ->and($email->getAttachments()[0]->getBody())->toStartWith('%PDF');
    }

    $this->assertDatabaseEmpty('dbo.api_jobs');
    $this->assertDatabaseEmpty('dbo.api_failed_jobs');
});

test('emails a company at the address in the order, else at a valid one from the ERP', function (?string $ordered, ?string $stored, ?string $expected) {
    Mail::fake();
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    Client::factory()->company()->create(['cnpcui' => 'RO12345678', 'email' => $stored]);

    $this->postJson('/api/v1/orders', orderPayload(
        [['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]],
        [...companyData('RO12345678'), 'email' => $ordered],
    ))->assertCreated();

    Mail::assertQueued(NewOrderInvoice::class, 1);

    if ($expected === null) {
        Mail::assertNotQueued(OrderConfirmation::class);
    } else {
        Mail::assertQueued(OrderConfirmation::class, fn (OrderConfirmation $mail) => $mail->hasTo($expected) && count($mail->to) === 1);
    }
})->with([
    'both' => ['comenzi@example.com', 'firma@example.com', 'comenzi@example.com'],
    'only in the ERP' => [null, 'firma@example.com ', 'firma@example.com'],
    'invalid in the ERP' => [null, 'a@example.com; b@example.com', null],
    'none' => [null, null, null],
]);

test('emails only the client when no admins are configured', function () {
    Mail::fake();
    config(['erp.order_admin_emails' => []]);
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();

    $this->postJson('/api/v1/orders', orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]))->assertCreated();

    Mail::assertQueued(OrderConfirmation::class, 1);
    Mail::assertNotQueued(NewOrderInvoice::class);
});

test('does not email again when the same order number is sent again', function () {
    Mail::fake();
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $payload = orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]);

    $this->postJson('/api/v1/orders', $payload)->assertCreated();
    $this->postJson('/api/v1/orders', $payload)->assertOk();

    Mail::assertQueuedCount(2);
});

test('does not email a rejected order', function () {
    Mail::fake();
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct([1]);

    $this->postJson('/api/v1/orders', orderPayload([['idprod' => $product->idprod, 'cant' => 2, 'pret' => 10]]))->assertUnprocessable();

    Mail::assertNothingQueued();
});

/**
 * An invoice with two VAT rates, placed through the API.
 *
 * @param  array<string, mixed>  $client
 */
function placedInvoice(array $client = []): Invoice
{
    Sanctum::actingAs(User::factory()->create());
    $food = stockedProduct([10], ['clasa' => 'LACTATE', 'grupa' => 'IAURT', 'art' => 'SKYR BIO', 'um' => 'KGR', 'tax1' => 0, 'tax2' => 0.11]);
    $other = stockedProduct([1000], ['clasa' => 'SACOSA', 'grupa' => 'BIO', 'art' => 'SACOSA BIO', 'um' => 'BUC', 'tax1' => 0.21, 'tax2' => 0]);

    test()->postJson('/api/v1/orders', [
        ...orderPayload([
            ['idprod' => $food->idprod, 'cant' => 1.252, 'pret' => 18],
            ['idprod' => $other->idprod, 'cant' => 1000, 'pret' => 1.65],
        ], $client),
        'adrliv' => 'Str. Livrare 2',
    ])->assertCreated();

    return Invoice::query()->sole();
}

test('the invoice shows the seller, the buyer, the lines and the totals', function () {
    $this->travelTo('2026-12-28 10:00:00');
    $invoice = placedInvoice([...companyData('RO12345678'), 'den' => 'Brânză & Țuică SRL', 'nrc' => 'J40/5/2020']);

    // 1.252 x 18 = 22.54 with 11% VAT; 1000 x 1.65 = 1650.00 with 21% VAT.
    $this->view('pdf.invoice', ['invoice' => $invoice->loadDetails()])
        ->assertSeeInOrder(['VÂNZĂTOR ȘI FIII SRL', 'Str. Magazinului 7', 'RO99999999', 'J40/1/2018', 'RO49TEST1234567812345678', 'Str. Punctului 9'])
        ->assertSeeInOrder(['TST', 'FA120260101699', '28-Dec-2026', 'Scadent la:', '28-Dec-2026'])
        ->assertSeeInOrder(['Brânză & Țuică SRL', 'J40/5/2020', 'RO12345678', 'Str. Exemplu 1', 'Bucuresti-Sector1', 'Str. Livrare 2'])
        ->assertSeeInOrder(['SKYR BIO', 'KGR', '1.252', '16.2162', '11%', '20.31', '2.23'])
        ->assertSeeInOrder(['SACOSA BIO', 'BUC', '1000.00', '1.3636', '21%', '1363.64', '286.36'])
        ->assertSeeInOrder(['Certificat de TEST', 'Ionescu Maria', '2000000000001'])
        ->assertSeeInOrder(['TVA 21 %', 'TVA 11 %', 'TVA 19 %', 'TVA 0 %'])
        ->assertSeeInOrder(['1383.95', '288.59', '1363.64', '286.36', '20.31', '2.23', '1672.54', 'Page 1 of 1'])
        ->assertDontSee('TVA la încasare');
});

test('a long invoice continues on a second page, with the totals only there', function () {
    $invoice = placedInvoice()->loadDetails();
    $invoice->setRelation('items', $invoice->items->pad(32, $invoice->items->first()));

    $html = (string) $this->view('pdf.invoice', ['invoice' => $invoice]);

    expect(substr_count($html, '1672.54'))->toBe(1);
    $this->view('pdf.invoice', ['invoice' => $invoice])->assertSeeInOrder(['Page 1 of 2', '1672.54', 'Page 2 of 2']);
});

test('the invoice also lists a VAT rate that the ERP layout does not have', function () {
    $invoice = placedInvoice()->loadDetails();
    $invoice->items->first()->cotatva = '0.09';

    $this->view('pdf.invoice', ['invoice' => $invoice])->assertSeeInOrder(['TVA 0 %', 'TVA 9 %', '20.31', '2.23']);
});

test('the invoice says when the seller pays VAT on collection', function () {
    DB::table('dbo.company')->update(['tvainc' => true]);

    $this->view('pdf.invoice', ['invoice' => placedInvoice()->loadDetails()])->assertSee('TVA la încasare');
});

test('the client is told what was ordered', function () {
    $mail = new OrderConfirmation(placedInvoice());

    $mail->assertHasSubject('Comanda WEB-1001 a fost înregistrată');
    $mail->assertSeeInOrderInHtml(['Ana Popescu', 'WEB-1001', 'SKYR BIO', '1,252 KGR', '22,54', 'SACOSA BIO', '1.000 BUC', '1.650,00', '1.672,54', 'Str. Livrare 2', 'VÂNZĂTOR ȘI FIII SRL']);
    $mail->assertSeeInText('SKYR BIO');
});

test('admins see who ordered and how to reach them', function () {
    $mail = new NewOrderInvoice(placedInvoice(['tel' => '0700000000']), 'comenzi@example.com');

    $mail->assertHasSubject('Comandă nouă WEB-1001 - Ana Popescu');
    $mail->assertSeeInOrderInHtml(['Ana Popescu', 'comenzi@example.com', '0700000000', 'SKYR BIO', '1.672,54']);
});

test('a client name cannot put a link in the emails', function () {
    $mail = new NewOrderInvoice(placedInvoice(['den' => '[Popescu](https://evil.example)']), 'ana@example.com');

    $mail->assertDontSeeInHtml('href="https://evil.example"', false);
});

test('reading an order returns 401 without a token', function (string $path) {
    $this->getJson("/api/v1/orders/11698{$path}")->assertUnauthorized();
})->with('order endpoints');

test('returns an order as it was answered when placed', function () {
    Sanctum::actingAs(User::factory()->create());
    $product = stockedProduct();
    $placed = $this->postJson('/api/v1/orders', orderPayload([['idprod' => $product->idprod, 'cant' => 1, 'pret' => 10]]))->assertCreated();

    $this->getJson("/api/v1/orders/{$placed->json('data.nrfact')}")->assertOk()->assertExactJson($placed->json());
});

test('downloads the invoice of an order as PDF by its order number', function (string $orderNumber) {
    $this->travelTo('2026-12-28 10:00:00');
    placedInvoice()->forceFill(['nrcmd' => $orderNumber])->save();

    $response = $this->get('/api/v1/orders/'.rawurlencode($orderNumber).'/invoice')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload('FA120260101699.pdf');

    expect($response->getContent())->toStartWith('%PDF');
})->with(['WEB-1001', 'only digits' => '1001', 'with a slash' => 'WEB/1001']);

test('the invoice is not found by its id', function () {
    $invoice = placedInvoice();

    $this->getJson("/api/v1/orders/{$invoice->nrfact}/invoice")->assertNotFound();
});

test('reading an unknown order returns 404', function (string $path) {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/orders/999999{$path}")->assertNotFound();
})->with('order endpoints');

test('reading an invoice made in the ERP returns 404', function (array $attributes) {
    $invoice = placedInvoice();
    $invoice->forceFill($attributes)->save();

    $this->getJson("/api/v1/orders/{$invoice->nrfact}")->assertNotFound();
    $this->getJson('/api/v1/orders/WEB-1001/invoice')->assertNotFound();
})->with([
    'other station' => [['compid' => 'Casa2']],
    'blank order number' => [['nrcmd' => '']],
    'no order number' => [['nrcmd' => null]],
]);

dataset('order endpoints', ['order' => '', 'invoice' => '/invoice']);
