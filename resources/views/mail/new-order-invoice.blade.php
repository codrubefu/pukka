<x-order-mail :invoice="$invoice">
Comandă nouă: **{{ $invoice->nrcmd }}** din {{ $invoice->datafact->format('d.m.Y') }}.

**Client:** {{ $invoice->client->fullName() }}

**Email:** {{ $clientEmail ?? 'fără adresă, clientul nu a primit confirmarea' }}

@if (filled($invoice->client->tel))
**Telefon:** {{ $invoice->client->tel }}

@endif
</x-order-mail>
