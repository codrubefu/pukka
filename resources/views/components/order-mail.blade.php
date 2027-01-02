@props(['invoice'])
{{-- Lines must not be indented: Markdown would show them as code. --}}
<x-mail::layout>
<x-slot:header>
<tr>
<td class="header">{{ $invoice->company->den }}</td>
</tr>
</x-slot:header>

{{ $slot }}

<x-mail::table>
| Produs | Cantitate | Valoare cu TVA |
|:-------|----------:|---------------:|
@foreach ($invoice->items as $item)
| {{ $item->art }} | {{ $item->printedQuantity() }} {{ $item->um }} | {{ number_format((float) bcadd($item->valoare, $item->tva, 2), 2, ',', '.') }} RON |
@endforeach
| **Total** | | **{{ number_format((float) $invoice->totalron, 2, ',', '.') }} RON** |
</x-mail::table>

@if (filled($invoice->adrliv))
**Adresa de livrare:** {{ $invoice->adrliv }}

@endif
@if ($invoice->exists)
Factura {{ $invoice->nrfactspec }} este atașată în format PDF.
@endif

<x-slot:footer>
<x-mail::footer>
{{ $invoice->company->den }}, CUI {{ $invoice->company->cnpcui }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
