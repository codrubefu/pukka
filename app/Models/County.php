<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * County from the existing ERP table. Clients refer to it by "idjudet".
 */
class County extends Model
{
    protected $table = 'dbo.judet';

    protected $primaryKey = 'idjudet';

    public $timestamps = false;
}
