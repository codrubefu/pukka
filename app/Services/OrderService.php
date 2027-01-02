<?php

namespace App\Services;

use App\Mail\NewOrderInvoice;
use App\Mail\OrderConfirmation;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ReceiptItem;
use App\Models\StockCost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Writes an order to the ERP tables the way the ERP writes an invoice without a cash
 * receipt: the client, the invoice with its lines, the stock and the client balance.
 *
 * Amounts are handled as strings with bcmath, never as floats.
 */
class OrderService
{
    /** The shops use these tables all day: lock single rows, not ranges like lockForUpdate(). */
    private const ROW_LOCK = 'with(rowlock,updlock)';

    /**
     * @param  array<string, mixed>  $order  Validated data of StoreOrderRequest
     */
    public function place(array $order): Invoice
    {
        return DB::transaction(function () use ($order): Invoice {
            $warehouse = config('erp.stock_gest');

            // Holding this row makes simultaneous orders wait for each other, so the checks
            // below for an existing order or client cannot miss one that is being written.
            $lastNumber = DB::table('dbo.gest')->lock(self::ROW_LOCK)->where('nrgest', $warehouse)->value('nrf')
                ?? throw new \RuntimeException("Warehouse [{$warehouse}] has no invoice number in dbo.gest.");

            $existing = Invoice::query()
                ->where('nrcmd', $order['nrcmd'])
                ->where('compid', config('erp.order_compid'))
                ->first();

            if ($existing) {
                return $existing;
            }

            $products = $this->products($order['produse']);
            $cost = $this->takeFromStock($order['produse'], $products);
            $lines = array_map(fn (array $item): array => $this->line($item, $products->find($item['idprod'])), $order['produse']);

            $client = $this->updateOrRegisterClient($order['client']);

            $number = (int) $lastNumber + 1;
            DB::table('dbo.gest')->where('nrgest', $warehouse)->update(['nrf' => $number]);

            $invoice = $this->createInvoice($order, $client, $lines, $cost, $number);

            $this->queueEmails($invoice, $this->clientEmail($order['client'], $client));

            return $invoice;
        }, attempts: 3);
    }

    /**
     * Only emails an order that is handled in the shop. Nothing is written to the ERP, so
     * the returned invoice is not saved and has no number.
     *
     * @param  array<string, mixed>  $order  Validated data of StoreOrderRequest
     */
    public function notifyInShop(array $order): Invoice
    {
        $products = $this->products($order['produse']);
        $this->checkStock($order['produse'], $products);

        $client = $this->clientQuery($order['client'])->first()
            ?? (new Client)->forceFill(Arr::only($order['client'], ['pj', 'den', 'prenume', 'email', 'tel']));

        $lines = array_map(fn (array $item): array => $this->line($item, $products->find($item['idprod'])), $order['produse']);

        $invoice = (new Invoice)->forceFill([
            ...$this->totals($lines),
            'idfirma' => 1,
            'idcl' => $client->idcl,
            'nrcmd' => $order['nrcmd'],
            'adrliv' => $order['adrliv'] ?? '',
            'datafact' => now(),
        ]);

        $invoice->setRelation('client', $client);
        $invoice->setRelation('items', (new InvoiceItem)->newCollection(array_map(
            fn (array $item, array $line): InvoiceItem => (new InvoiceItem)->forceFill([...$line, 'um' => $products->find($item['idprod'])->um]),
            $order['produse'],
            $lines,
        )));

        DB::transaction(fn () => $this->queueEmails($invoice, $this->clientEmail($order['client'], $client)));

        return $invoice;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return Collection<int, Product>
     */
    private function products(array $items): Collection
    {
        $products = Product::query()
            ->select(['idprod', 'clasa', 'grupa', 'art', 'um', 'tax1', 'tax2'])
            ->active()
            ->findMany(array_column($items, 'idprod'));

        $errors = [];

        foreach ($items as $index => $item) {
            if (! $products->contains($item['idprod'])) {
                $errors["produse.{$index}.idprod"] = 'The product does not exist or is not active.';
            }
        }

        return $errors === [] ? $products : throw ValidationException::withMessages($errors);
    }

    /**
     * The total quantity of each product, by product id.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<int, string>
     */
    private function quantities(array $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $quantities[(int) $item['idprod']] = bcadd($quantities[(int) $item['idprod']] ?? '0', (string) $item['cant'], 3);
        }

        // The same order in every request, so that two of them cannot lock each other out.
        ksort($quantities);

        return $quantities;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, string>
     */
    private function stockErrors(array $items, int $idprod): array
    {
        $errors = [];

        foreach ($items as $index => $item) {
            if ((int) $item['idprod'] === $idprod) {
                $errors["produse.{$index}.cant"] = 'There is not enough stock for this product.';
            }
        }

        return $errors;
    }

    /**
     * Rejects an order above the available stock, without locking or changing it.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  Collection<int, Product>  $products
     */
    private function checkStock(array $items, Collection $products): void
    {
        $quantities = $this->quantities($items);
        $unclosedSales = $this->unclosedSales(array_keys($quantities));
        $errors = [];

        foreach ($quantities as $idprod => $quantity) {
            $stock = ProductStock::query()->where($this->stockKey($products->find($idprod)))->first();

            if (! $this->isEnough($stock, $quantity, $unclosedSales[$idprod] ?? '0')) {
                $errors += $this->stockErrors($items, $idprod);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function stockKey(Product $product): array
    {
        return [...$product->only(['clasa', 'grupa', 'art']), 'gest' => config('erp.stock_gest')];
    }

    /**
     * @param  string  $unclosedSales  Already sold, but still in the ERP stock
     */
    private function isEnough(?ProductStock $stock, string $quantity, string $unclosedSales): bool
    {
        return $stock !== null && bccomp(bcsub($stock->disponibil ?? '0', $unclosedSales, 3), $quantity, 3) >= 0;
    }

    /**
     * Takes the ordered quantities out of the warehouse, oldest stock layers first.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  Collection<int, Product>  $products
     * @return string What the products cost the shop
     */
    private function takeFromStock(array $items, Collection $products): string
    {
        $quantities = $this->quantities($items);

        // Read before the stock: if a register is closed in between, its sales are subtracted
        // twice and the order may be refused, but never accepted without enough stock.
        $unclosedSales = $this->unclosedSales(array_keys($quantities));

        $cost = '0';
        $errors = [];

        foreach ($quantities as $idprod => $quantity) {
            $productCost = $this->takeProductFromStock($products->find($idprod), $quantity, $unclosedSales[$idprod] ?? '0');

            if ($productCost === null) {
                $errors += $this->stockErrors($items, $idprod);
            }

            $cost = bcadd($cost, $productCost ?? '0', 7);
        }

        return $errors === [] ? $this->round($cost, 2) : throw ValidationException::withMessages($errors);
    }

    /**
     * What the registers sold and the ERP has not taken out of the stock yet, by product id.
     *
     * @param  list<int>  $productIds
     * @return array<int, string>
     */
    private function unclosedSales(array $productIds): array
    {
        return ReceiptItem::query()
            ->unclosed()
            ->join('dbo.genprod', 'dbo.genprod.art', '=', 'dbo.trzdetcf.art')
            ->whereIn('dbo.genprod.idprod', $productIds)
            ->groupBy('dbo.genprod.idprod')
            ->selectRaw('dbo.genprod.idprod, sum(dbo.trzdetcf.cant) as sold')
            ->pluck('sold', 'idprod')
            ->all();
    }

    /**
     * @param  string  $unclosedSales  Already sold, but still in the ERP stock; the ERP takes it out
     * @return string|null The cost, or null if there is not enough stock
     */
    private function takeProductFromStock(Product $product, string $quantity, string $unclosedSales): ?string
    {
        $key = $this->stockKey($product);

        $stock = ProductStock::query()->lock(self::ROW_LOCK)->where($key)->first();

        if (! $this->isEnough($stock, $quantity, $unclosedSales)) {
            return null;
        }

        $layers = StockCost::query()
            ->lock(self::ROW_LOCK)
            ->where($key)
            ->where('cantstoc', '>', 0)
            ->orderBy('datacost')
            ->orderBy('idstoccost')
            ->get();

        $missing = $quantity;
        $cost = '0';

        foreach ($layers as $layer) {
            if (bccomp($missing, '0', 3) === 0) {
                break;
            }

            $taken = bccomp($layer->cantstoc, $missing, 3) < 0 ? $layer->cantstoc : $missing;
            $missing = bcsub($missing, $taken, 3);
            $cost = bcadd($cost, bcmul($taken, $layer->cost ?? '0', 7), 7);

            $layer->forceFill([
                'cantout' => bcadd($layer->cantout ?? '0', $taken, 3),
                'data' => now(),
            ])->save();
        }

        if (bccomp($missing, '0', 3) !== 0) {
            return null;
        }

        $stock->newQuery()->whereKey($stock->getKey())->decrement('stoc', $quantity);

        return $cost;
    }

    /**
     * The price includes VAT. The VAT is what remains after the net value, so that the
     * invoice total is exactly what the client pays.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function line(array $item, Product $product): array
    {
        // The ERP fills in only one of the two rates.
        $rate = bcadd($product->tax1 ?? '0', $product->tax2 ?? '0', 4);
        $divisor = bcadd('1', $rate, 4);

        $gross = $this->round(bcmul((string) $item['pret'], (string) $item['cant'], 5), 2);
        $net = $this->round(bcdiv($gross, $divisor, 10), 2);
        $unitPrice = $this->round(bcdiv((string) $item['pret'], $divisor, 10), 4);

        return [
            ...$product->only(['clasa', 'grupa', 'art']),
            'cant' => $item['cant'],
            'cantf' => $item['cant'],
            'preturon' => $unitPrice,
            'preturondisc' => $unitPrice,
            'redproc' => 0,
            'cotatva' => $rate,
            'valoare' => $net,
            'tva' => bcsub($gross, $net, 2),
        ];
    }

    /**
     * The net value, VAT and total of the lines.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array{stotalron: string, tva: string, totalron: string}
     */
    private function totals(array $lines): array
    {
        $net = array_reduce($lines, fn (string $sum, array $line): string => bcadd($sum, $line['valoare'], 2), '0');
        $vat = array_reduce($lines, fn (string $sum, array $line): string => bcadd($sum, $line['tva'], 2), '0');

        return ['stotalron' => $net, 'tva' => $vat, 'totalron' => bcadd($net, $vat, 2)];
    }

    /**
     * The clients in the ERP that match the order, oldest first.
     *
     * @param  array<string, mixed>  $data
     * @return Builder<Client>
     */
    private function clientQuery(array $data): Builder
    {
        return Client::query()
            ->when(
                (bool) $data['pj'],
                fn ($query) => $query->companyWithTaxNumber($data['cnpcui']),
                fn ($query) => $query->where('pj', false)->where('email', $data['email']),
            )
            ->orderBy('idcl');
    }

    /**
     * An existing client gets the details given in the order; those left out stay as they
     * are in the ERP, and so does the tax number of a company, which it was found by.
     *
     * @param  array<string, mixed>  $data
     */
    private function updateOrRegisterClient(array $data): Client
    {
        $isCompany = (bool) $data['pj'];
        $client = $this->clientQuery($data)->lock(self::ROW_LOCK)->first();

        if ($client === null) {
            return $this->registerClient($data, $isCompany);
        }

        $details = $this->clientDetails($data);

        if (! $isCompany && ($data['cnpcui'] ?? null) !== Client::NO_CNP) {
            $details['cnpcui'] = $data['cnpcui'] ?? '';
        }

        $client->forceFill(array_filter($details, filled(...)))->save();

        return $client;
    }

    /**
     * The client columns that come from the order, blank where the order has no value.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private function clientDetails(array $data): array
    {
        return [
            'den' => $data['den'],
            'prenume' => $data['prenume'] ?? '',
            'nrc' => $data['nrc'] ?? '',
            'email' => $data['email'] ?? '',
            'tel' => $data['tel'] ?? '',
            'adresa1' => $data['adresa1'],
            'oras' => $data['oras'],
            'judet' => (string) $data['idjudet'],
            'cp' => $data['cp'] ?? '',
        ];
    }

    /**
     * The fixed values are the ones the ERP gives to a new client.
     *
     * @param  array<string, mixed>  $data
     */
    private function registerClient(array $data, bool $isCompany): Client
    {
        $blank = array_fill_keys([
            'adresa2', 'reg', 'fax', 'contact', 'mobilcontact', 'emailcontact', 'dirgen', 'teldg', 'emaildg',
            'dircom', 'teldc', 'emaildc', 'trsfact', 'listapreturi', 'contvanz1', 'contvanz2', 'contvanz3',
            'cardid', 'idpartener', 'codtpd', 'banca', 'cont',
        ], '');

        $disabled = array_fill_keys([
            'comceruta', 'bloccredit', 'blocproforme', 'blocfactura', 'emailfact', 'emailfisacli', 'delegati', 'agentiv',
        ], false);

        return Client::forceCreate([
            ...$blank,
            ...$disabled,
            ...$this->clientDetails($data),
            'idfirma' => 1,
            'activ' => true,
            'pj' => $isCompany,
            'cnpcui' => $isCompany ? Client::normalizeTaxNumber($data['cnpcui']) : ($data['cnpcui'] ?? Client::NO_CNP),
            'tara' => 1,
            'modp' => 'Numerar',
            'discount' => 0,
            'valuta' => 'RON',
            'tax1' => 0.24,
            'tax2' => 0,
            'tax3' => 0,
            'termenp' => 0,
            'limcredit' => 0,
            'limba' => 'Romana',
            'modlivrare' => 'EXW',
            'scadenta' => 1,
            'soldcurent' => 0,
            'copii' => 1,
            'formatfact' => 'implicit',
            'formatproforma' => 'implicit',
            'formatcotatie' => 'implicit',
            'utilizator' => config('erp.order_compid'),
            'datacreare' => now(),
            'data' => now(),
        ]);
    }

    /**
     * The invoice is left unpaid ("sold"); payments are recorded in the ERP.
     *
     * @param  array<string, mixed>  $order
     * @param  list<array<string, mixed>>  $lines
     */
    private function createInvoice(array $order, Client $client, array $lines, string $cost, int $number): Invoice
    {
        $warehouse = config('erp.stock_gest');
        $now = now();

        $totals = $this->totals($lines);
        $total = $totals['totalron'];
        $balance = $client->soldcurent ?? '0';

        $blank = array_fill_keys(['nrfactfisc', 'nume', 'cnp', 'ciserie', 'cinr', 'cipol', 'auto', 'nrauto', 'nrseg', 'com', 'userlogin'], '');

        $invoice = Invoice::forceCreate([
            ...$blank,
            'idfirma' => 1,
            'nrdep' => 1,
            'nrgest' => $warehouse,
            'idcl' => $client->idcl,
            ...$totals,
            // Not a rate: the ERP writes 24 on every invoice; the real rates are on the lines.
            'cotatva' => 24,
            'sold' => $total,
            'itotalron' => 0,
            'modp' => 'Numerar',
            'tipv' => 'RON',
            'valuta' => 'RON',
            'tip' => 'CP',
            'nrfactspec' => sprintf('FA%d%s01%05d', $warehouse, $now->format('Y'), $number),
            'nrcmd' => $order['nrcmd'],
            'adrliv' => $order['adrliv'] ?? '',
            'idpers' => config('erp.invoice_person'),
            'costtot' => $cost,
            'soldcl' => $balance,
            'validat' => true,
            'compid' => config('erp.order_compid'),
            'datafact' => $now,
            'datascad' => $now,
            'dataliv' => $now,
            'data' => $now,
        ]);

        foreach ($lines as $line) {
            InvoiceItem::forceCreate([
                ...$line,
                ...array_fill_keys(['upccl', 'nrlot', 'ruta', 'com'], ''),
                'idfirma' => 1,
                'nrfact' => $invoice->nrfact,
                'idcl' => $client->idcl,
                'compid' => config('erp.order_compid'),
                'data' => $now,
            ]);
        }

        $client->forceFill(['soldcurent' => bcadd($balance, $total, 2)])->save();

        return $invoice;
    }

    /**
     * Called inside the transaction on purpose: the queue is a table of the same database,
     * so the invoice and its emails are saved together or not at all.
     */
    private function queueEmails(Invoice $invoice, ?string $clientEmail): void
    {
        if ($clientEmail !== null) {
            Mail::to($clientEmail)->queue(new OrderConfirmation($invoice));
        }

        $admins = config('erp.order_admin_emails');

        if ($admins !== []) {
            Mail::to($admins)->queue(new NewOrderInvoice($invoice, $clientEmail));
        }
    }

    /**
     * The address given in the order, or else the one in the ERP, which is free text there.
     *
     * @param  array<string, mixed>  $data
     */
    private function clientEmail(array $data, Client $client): ?string
    {
        if (filled($data['email'] ?? null)) {
            return $data['email'];
        }

        return filter_var(trim($client->email ?? ''), FILTER_VALIDATE_EMAIL) ?: null;
    }

    /**
     * Rounds a positive amount half up.
     */
    private function round(string $amount, int $decimals): string
    {
        return bcadd($amount, '0.'.str_repeat('0', $decimals).'5', $decimals);
    }
}
