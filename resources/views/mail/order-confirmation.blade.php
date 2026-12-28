<x-order-mail :invoice="$invoice">
Bună ziua, {{ $invoice->client->fullName() }},

Îți mulțumim! Comanda **{{ $invoice->nrcmd }}** din {{ $invoice->datafact->format('d.m.Y') }} a fost înregistrată. Iată ce ai comandat:
</x-order-mail>
