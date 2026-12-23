<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Product class from the existing ERP table.
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    protected $table = 'dbo.clsprod';

    protected $primaryKey = 'idclasa';

    public $timestamps = false;

    /**
     * @return BelongsToMany<Subcategory, $this, CategorySubcategory>
     */
    public function subcategories(): BelongsToMany
    {
        return $this->belongsToMany(Subcategory::class, 'dbo.clsgrp', 'idclasa', 'idgrupa')
            ->using(CategorySubcategory::class);
    }

    /**
     * @param  Builder<Category>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($this->qualifyColumn('activ'), true);
    }

    /**
     * The column is char(30), so SQL Server pads it with spaces.
     *
     * @return Attribute<?string, never>
     */
    protected function den(): Attribute
    {
        return Attribute::get(fn (?string $value) => $value === null ? null : rtrim($value));
    }
}
