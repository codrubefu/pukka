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

    /*
    |--------------------------------------------------------------------------
    | Orders
    |--------------------------------------------------------------------------
    |
    | Orders are written as invoices (dbo.trzfact). "order_compid" is the station
    | name put on them; it also tells them apart from invoices made in the ERP.
    | "invoice_person" is the person (idpers) who issues them.
    |
    */

    'order_compid' => env('ERP_ORDER_COMPID', 'Casa1'),

    'invoice_person' => (int) env('ERP_INVOICE_PERSON', 8),

    /*
    |--------------------------------------------------------------------------
    | Order Emails
    |--------------------------------------------------------------------------
    |
    | Addresses that receive the invoice of every new order, comma separated in
    | the environment. Without any, only the client is emailed.
    |
    */

    'order_admin_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('ORDER_ADMIN_EMAILS', ''))))),

];
