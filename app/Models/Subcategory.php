<?php

namespace App\Models;

use Database\Factories\SubcategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Product group from the existing ERP table.
 */
class Subcategory extends Model
{
    /** @use HasFactory<SubcategoryFactory> */
    use HasFactory;

    protected $table = 'dbo.grpprod';

    protected $primaryKey = 'idgrupa';

    public $timestamps = false;

    /**
     * @param  Builder<Subcategory>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('activ'), true);
    }

    /**
     * The column is char(20), so SQL Server pads it with spaces.
     *
     * @return Attribute<?string, never>
     */
    protected function den(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value === null ? null : rtrim($value));
    }
}
