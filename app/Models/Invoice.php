<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Invoice (series "FA", without a cash receipt) from the existing ERP table.
 */
class Invoice extends Model
{
    protected $table = 'dbo.trzfact';

    protected $primaryKey = 'nrfact';

    public $timestamps = false;

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'nrfact', 'nrfact')->orderBy('idtrzf');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'idcl', 'idcl');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'idfirma', 'idfirma')->select(Company::INVOICE_COLUMNS);
    }

    /**
     * The person who issued the invoice.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'idpers', 'idpersonal')->select(Employee::INVOICE_COLUMNS);
    }

    /**
     * Only invoices of orders placed through the API, not the ones made in the ERP.
     *
     * @param  Builder<Invoice>  $query
     */
    #[Scope]
    protected function placedOnline(Builder $query): void
    {
        $query->where('compid', config('erp.order_compid'))->where('nrcmd', '<>', '');
    }

    /**
     * Loads all that is printed on the invoice.
     */
    public function loadDetails(): static
    {
        return $this->loadMissing(['company', 'issuer', 'client.county', 'items' => fn ($query) => $query->withUnit()]);
    }

    /**
     * The value and VAT of the lines for each VAT rate, lowest rate first.
     *
     * @return list<array{cotatva: string, valoare: string, tva: string}>
     */
    public function vatTotals(): array
    {
        return $this->items
            ->groupBy('cotatva')
            ->sortKeys()
            ->map(fn ($items): array => [
                'cotatva' => $items->first()->cotatva,
                'valoare' => $items->reduce(fn (string $sum, InvoiceItem $item): string => bcadd($sum, $item->valoare, 2), '0'),
                'tva' => $items->reduce(fn (string $sum, InvoiceItem $item): string => bcadd($sum, $item->tva, 2), '0'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nrfact' => 'integer',
            'idfirma' => 'integer',
            'idcl' => 'integer',
            'nrfactspec' => RightTrimmed::class,
            'stotalron' => 'decimal:2',
            'tva' => 'decimal:2',
            'totalron' => 'decimal:2',
            'datafact' => 'datetime',
            'datascad' => 'datetime',
            'dataliv' => 'datetime',
            'data' => 'datetime',
        ];
    }
}
