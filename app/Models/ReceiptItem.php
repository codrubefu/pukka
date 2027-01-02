<?php

namespace App\Models;

use Database\Factories\ReceiptItemFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Cash register receipt line from the existing ERP table. It has only the "art" of the
 * product, which is unique in dbo.genprod. Returns have a negative quantity.
 *
 * The ERP takes the lines out of dbo.detprod only when the register is closed, and then
 * marks them with "inchidzi".
 */
class ReceiptItem extends Model
{
    /** @use HasFactory<ReceiptItemFactory> */
    use HasFactory;

    protected $table = 'dbo.trzdetcf';

    protected $primaryKey = 'idtrzf';

    public $timestamps = false;

    /**
     * Lines not taken out of the stock yet, whatever their day: a register can stay
     * unclosed for several days.
     *
     * @param  Builder<ReceiptItem>  $query
     */
    #[Scope]
    protected function unclosed(Builder $query): void
    {
        $query->where($this->qualifyColumn('inchidzi'), false);
    }
}
