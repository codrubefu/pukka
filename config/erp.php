<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Stock Warehouse
    |--------------------------------------------------------------------------
    |
    | Number (dbo.gest.nrgest) of the warehouse whose stock is listed for each
    | product. The others hold goods that are not for sale, such as damaged or
    | expired ones, so their stock must not be added up.
    |
    */

    'stock_gest' => (int) env('ERP_STOCK_GEST', 1),

];
