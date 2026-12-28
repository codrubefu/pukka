<?php

namespace App\Models;

use App\Casts\RightTrimmed;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Client from the existing ERP table: a company ("pj") or a person.
 */
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    /** Tax number that stands for a person who gave no CNP. */
    public const NO_CNP = '0000000000000';

    protected $table = 'dbo.client';

    protected $primaryKey = 'idcl';

    public $timestamps = false;

    public static function normalizeTaxNumber(string $taxNumber): string
    {
        return strtoupper(preg_replace('/\s+/', '', $taxNumber));
    }

    /**
     * @return BelongsTo<County, $this>
     */
    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class, 'judet', 'idjudet');
    }

    public function fullName(): string
    {
        return trim("{$this->prenume} {$this->den}");
    }

    public function hasTaxNumber(): bool
    {
        return filled($this->cnpcui) && $this->cnpcui !== self::NO_CNP;
    }

    /**
     * Companies with this tax number. The ERP holds it as "123", "RO123" or "RO 123".
     *
     * @param  Builder<Client>  $query
     */
    #[Scope]
    protected function companyWithTaxNumber(Builder $query, string $taxNumber): void
    {
        $number = preg_replace('/^RO/', '', self::normalizeTaxNumber($taxNumber));

        $query->where('pj', true)->whereIn('cnpcui', [$number, "RO{$number}", "RO {$number}"]);
    }

    /**
     * The audit trigger of this table inserts into another table with an identity, so the
     *
     * @@IDENTITY that Laravel reads is the id of the audit row. SCOPE_IDENTITY() is not
     * affected by triggers, but it has to run in the same batch as the insert.
     *
     * @param  Builder<Client>  $query
     * @param  array<string, mixed>  $attributes
     */
    protected function insertAndSetId(Builder $query, $attributes): void
    {
        $base = $query->toBase();
        $insert = $base->getGrammar()->compileInsert($base, $attributes);

        $row = $base->getConnection()->selectFromWriteConnection(
            "SET NOCOUNT ON; {$insert}; SELECT CAST(SCOPE_IDENTITY() AS bigint) AS id",
            $base->cleanBindings(array_values($attributes)),
        )[0];

        $this->setAttribute($this->getKeyName(), (int) $row->id);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'idcl' => 'integer',
            'activ' => 'boolean',
            'pj' => 'boolean',
            'cnpcui' => RightTrimmed::class,
            'prenume' => RightTrimmed::class,
            'oras' => RightTrimmed::class,
            'judet' => RightTrimmed::class,
            'tel' => RightTrimmed::class,
            'soldcurent' => 'decimal:2',
            'datacreare' => 'datetime',
            'data' => 'datetime',
        ];
    }
}
