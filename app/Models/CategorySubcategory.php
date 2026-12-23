<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Link between categories and subcategories from the existing ERP table.
 *
 * Its keys are char columns while the linked tables use numeric ones. Without
 * the integer casts Eloquent cannot match the space-padded keys to a category.
 */
class CategorySubcategory extends Pivot
{
    protected $table = 'dbo.clsgrp';

    protected $primaryKey = 'idleg';

    public $incrementing = true;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'idclasa' => 'integer',
            'idgrupa' => 'integer',
        ];
    }
}
