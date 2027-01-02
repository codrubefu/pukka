{{-- Copy of the invoice printed by the ERP (Crystal Reports), with everything at the same place on the page. --}}
@php
    $seller = $invoice->company;
    $buyer = $invoice->client;
    $issuer = $invoice->issuer;

    $amount = fn (string $value, int $decimals = 2): string => number_format((float) $value, $decimals, '.', '');
    $percent = fn (string $rate): string => (string) round((float) $rate * 100, 2);
    // Two decimals, or three for weighed goods such as 1.252 KGR.
    $quantity = fn (string $value): string => preg_replace('/(\.\d\d)0$/', '$1', $amount($value, 3));
    $asset = fn (string $path): string => 'file://'.str_replace('\\', '/', resource_path($path));

    $buyerAddress = collect([
        $buyer->adresa1,
        filled($buyer->cp) ? 'CP:'.trim($buyer->cp) : null,
        filled($buyer->oras) ? 'Oras:'.$buyer->oras : null,
        $buyer->county ? 'Jud:'.trim($buyer->county->den) : null,
    ])->filter()->implode(' ');

    // The rates that the ERP always lists, then any other rate on this invoice.
    $vatTotals = collect($invoice->vatTotals())->keyBy('cotatva');
    $vatRates = collect(['0.21', '0.11', '0.19', '0.00'])->merge($vatTotals->pluck('cotatva'))->unique()->values();

    $pages = $invoice->items->chunk(31);

    // Left, top, width and height of each line.
    $rules = [
        [24, 164.3, 558.25, 0], [24, 194.65, 558.25, 0], [24, 209.05, 558.25, 0], [24, 624.2, 558.25, 0], [24, 657.55, 558.25, 0], [24, 761.3, 558.25, 0],
        [372.25, 680.3, 210, 0], [372.25, 732, 210, 0],
        [24, 164.3, 0, 597], [582.25, 164.3, 0, 597],
        [48.25, 164.3, 0, 459.9], [288.25, 164.3, 0, 459.9], [318.25, 164.3, 0, 459.9], [367, 164.3, 0, 459.9], [432.25, 164.3, 0, 459.9], [462.25, 164.3, 0, 459.9], [522.25, 164.3, 0, 459.9],
        [126.25, 657.55, 0, 103.75], [372.25, 657.55, 0, 103.75], [432.25, 657.55, 0, 103.75], [522.25, 657.55, 0, 74.45],
    ];
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $invoice->nrfactspec }}</title>
    <style>
        @font-face { font-family: 'Liberation Serif'; font-weight: normal; font-style: normal; src: url('{{ $asset('fonts/LiberationSerif-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Liberation Serif'; font-weight: bold; font-style: normal; src: url('{{ $asset('fonts/LiberationSerif-Bold.ttf') }}') format('truetype'); }
        @font-face { font-family: 'Liberation Serif'; font-weight: normal; font-style: italic; src: url('{{ $asset('fonts/LiberationSerif-Italic.ttf') }}') format('truetype'); }
        @page { margin: 0; }
        body { margin: 0; font-family: 'Liberation Serif', serif; line-height: 1.15; color: #000; }
        .page { position: relative; width: 595pt; height: 840pt; }
        .next { page-break-before: always; }
        .page div, .page img { position: absolute; }
        .rule { border: 0 solid #000; }
        .dots { border-top: 0.7pt dotted #000; left: 419.25pt; width: 162pt; }
    </style>
</head>
<body>
@foreach ($pages as $items)
    <div class="page {{ $loop->first ? '' : 'next' }}">
        @foreach ($rules as [$left, $top, $width, $height])
            <div class="rule" style="left: {{ $left }}pt; top: {{ $top }}pt; width: {{ $width }}pt; height: {{ $height }}pt; {{ $height ? 'border-left-width' : 'border-top-width' }}: 0.5pt;"></div>
        @endforeach

        <x-invoice-text x="30" y="26" width="205" size="8.8" bold>{{ $seller->den }}</x-invoice-text>
        <x-invoice-text x="30" y="41.9" width="205">{{ collect([$seller->adresa1, $seller->judet])->filter()->implode(' ') }}</x-invoice-text>
        <x-invoice-text x="30" y="53.9">Email: {{ $seller->email }}</x-invoice-text>
        <x-invoice-text x="30" y="65.9">Tel. {{ $seller->tel }} &nbsp; Fax {{ $seller->fax }}</x-invoice-text>
        <x-invoice-text x="30" y="78.7">C.U.I. {{ $seller->cnpcui }} &nbsp; Nr.Reg.Com. {{ $seller->nrc }}</x-invoice-text>
        <x-invoice-text x="30.2" y="91">Capital social:</x-invoice-text>
        <x-invoice-text x="86.3" y="91">@if (filled($seller->capitalsoc)){{ $seller->capitalsoc }} RON @endif</x-invoice-text>
        <x-invoice-text x="30.7" y="101.3">Banca:</x-invoice-text>
        <x-invoice-text x="57" y="101.3">{{ $seller->banca1 }}</x-invoice-text>
        <x-invoice-text x="30.2" y="113.5">Cont:</x-invoice-text>
        <x-invoice-text x="57" y="113.5">{{ $seller->iban1 }}</x-invoice-text>
        <x-invoice-text x="30.2" y="125.3">Banca:</x-invoice-text>
        <x-invoice-text x="57" y="125.3">{{ $seller->banca2 }}</x-invoice-text>
        <x-invoice-text x="30.4" y="137.7">Cont:</x-invoice-text>
        <x-invoice-text x="57" y="137.7">{{ $seller->iban2 }}</x-invoice-text>
        <x-invoice-text x="31.5" y="149" bold>Punct lucru:</x-invoice-text>
        <x-invoice-text x="81.8" y="149" width="158" size="7.95" bold>{{ $seller->adresa2 }}</x-invoice-text>

        <x-invoice-text x="226.5" y="57.2" width="125" size="9.75" align="center" bold>= COPIE CLIENT =</x-invoice-text>
        <x-invoice-text x="264" y="83.7" size="12.35" bold>FACTURA</x-invoice-text>
        <x-invoice-text x="226.9" y="101">Seria:</x-invoice-text>
        <x-invoice-text x="268.5" y="100" size="7.95" bold>{{ $seller->serie }}</x-invoice-text>
        <x-invoice-text x="226.5" y="113.5">Factura Nr.:</x-invoice-text>
        <x-invoice-text x="268.5" y="113.6" size="7.95" bold>{{ $invoice->nrfactspec }}</x-invoice-text>
        <x-invoice-text x="226.5" y="128.8">Data.:</x-invoice-text>
        <x-invoice-text x="268.5" y="129" size="7.95" bold>{{ $invoice->datafact->format('d-M-Y') }}</x-invoice-text>
        <x-invoice-text x="244.5" y="156.5" size="8">Scadent la:</x-invoice-text>
        <x-invoice-text x="291.9" y="156.5" size="7.95" bold>{{ $invoice->datascad->format('d-M-Y') }}</x-invoice-text>

        <div class="dots" style="top: 38.5pt;"></div>
        <div class="dots" style="top: 62.3pt;"></div>
        <div class="dots" style="top: 73.8pt;"></div>
        <div class="dots" style="top: 106.8pt;"></div>
        <x-invoice-text x="370.5" y="24">Cumparator.:</x-invoice-text>
        <x-invoice-text x="418.5" y="26" width="163" size="8.8" bold cover>{{ $buyer->fullName() }}</x-invoice-text>
        <x-invoice-text x="375.4" y="58.5">Nr.Reg.Com.</x-invoice-text>
        <x-invoice-text x="419.7" y="58.5">{{ $buyer->nrc }}</x-invoice-text>
        <x-invoice-text x="375.4" y="70.5">C.U.I.:</x-invoice-text>
        <x-invoice-text x="419.7" y="70.5">{{ $buyer->cnpcui }}</x-invoice-text>
        <x-invoice-text x="374.6" y="84">Sediul:</x-invoice-text>
        <x-invoice-text x="419.2" y="84" width="162" cover>{{ $buyerAddress }}</x-invoice-text>
        <x-invoice-text x="419.1" y="116.2" width="162">Cont: {{ $buyer->cont }}</x-invoice-text>
        <x-invoice-text x="419.1" y="128.2" width="162">Banca: {{ $buyer->banca }}</x-invoice-text>
        <x-invoice-text x="374.6" y="143" bold>Punct lucru:</x-invoice-text>
        <x-invoice-text x="419.1" y="143" width="162">{{ $invoice->adrliv }}</x-invoice-text>

        <x-invoice-text x="24" y="174.8" width="24" size="8" align="center">Nr.<br>Crt</x-invoice-text>
        <x-invoice-text x="48" y="180.9" width="240" size="8" align="center">Denumirea produselor sau a serviciilor</x-invoice-text>
        <x-invoice-text x="288" y="180.9" width="30" size="8" align="center">U-M</x-invoice-text>
        <x-invoice-text x="318" y="180.9" width="49" size="8" align="center">Cantitate</x-invoice-text>
        <x-invoice-text x="367" y="174.9" width="65" size="8" align="center">Pret Unitar</x-invoice-text>
        <x-invoice-text x="367" y="186" width="65" align="center">fara TVA -RON</x-invoice-text>
        <x-invoice-text x="432" y="174.9" width="30" size="8" align="center">Cota</x-invoice-text>
        <x-invoice-text x="432" y="186.8" width="30" size="8" align="center">TVA</x-invoice-text>
        <x-invoice-text x="462" y="174.9" width="60" size="8" align="center">Valoarea</x-invoice-text>
        <x-invoice-text x="462" y="186.8" width="60" size="8" align="center">RON</x-invoice-text>
        <x-invoice-text x="522" y="174.9" width="60" size="8" align="center">Valoarea TVA</x-invoice-text>
        <x-invoice-text x="522" y="186.8" width="60" size="8" align="center">RON</x-invoice-text>
        @foreach ([[24, 24], [48, 240], [288, 30], [318, 49], [367, 65], [432, 30], [462, 60], [522, 60]] as $number => [$left, $width])
            <x-invoice-text :x="$left" y="204.8" :width="$width" size="8" align="center">{{ $number }}</x-invoice-text>
        @endforeach

        @foreach ($items as $index => $item)
            @php $y = 220.5 + $loop->index * 12.75; @endphp
            <x-invoice-text x="24" :y="$y" width="24" size="8" align="center">{{ $index + 1 }}</x-invoice-text>
            <x-invoice-text x="54" :y="$y" width="232" size="8">{{ $item->art }}</x-invoice-text>
            <x-invoice-text x="288" :y="$y" width="30" size="8" align="center">{{ $item->um }}</x-invoice-text>
            <x-invoice-text x="362.5" :y="$y" size="8" align="right">{{ $quantity($item->cant) }}</x-invoice-text>
            <x-invoice-text x="429" :y="$y" size="8" align="right">{{ $amount($item->preturon, 4) }}</x-invoice-text>
            <x-invoice-text x="432" :y="$y" width="30" size="8" align="center">{{ $percent($item->cotatva) }}%</x-invoice-text>
            <x-invoice-text x="516.5" :y="$y" size="8" align="right">{{ $amount($item->valoare) }}</x-invoice-text>
            <x-invoice-text x="578" :y="$y" size="8" align="right">{{ $amount($item->tva) }}</x-invoice-text>
        @endforeach

        <x-invoice-text x="36" y="635" width="540" size="7.95" bold>{{ $seller->endfact1 }}@if ($seller->tvainc)<br>TVA la încasare @endif</x-invoice-text>

        <x-invoice-text x="24" y="698" width="102" size="8.95" align="center">L. S.</x-invoice-text>
        @if ($issuer)
            <x-invoice-text x="24" y="721.1" width="102" size="8" align="center">{{ $issuer->fullName() }}</x-invoice-text>
            <x-invoice-text x="24" y="733.1" width="102" size="8" align="center">CNP: {{ $issuer->cnp }}</x-invoice-text>
        @endif

        <x-invoice-text x="132" y="679.1" size="8">Date privind expeditia:</x-invoice-text>
        <x-invoice-text x="132" y="691.1" size="8">Nume delegat:</x-invoice-text>
        <x-invoice-text x="132" y="703.1" size="8">CNP:</x-invoice-text>
        <x-invoice-text x="132" y="715.1" size="8">CI seria si nr:</x-invoice-text>
        <x-invoice-text x="279.4" y="715.1" size="8">eliberata de:</x-invoice-text>
        <x-invoice-text x="132" y="727.1" size="8">Mijloc transport:</x-invoice-text>
        <x-invoice-text x="264" y="727.1" size="8">nr:</x-invoice-text>
        <x-invoice-text x="132" y="739.1" size="8">Expedierea s-a efectuat in prezenta noastra la:</x-invoice-text>
        <x-invoice-text x="132" y="750.3">Semnaturile: {{ str_repeat('.', 83) }}</x-invoice-text>

        <x-invoice-text x="372" y="673.5" width="60" size="7.95" align="center" bold>TOTAL</x-invoice-text>
        <x-invoice-text x="372" y="742.2" width="60" align="center">Semnatura<br>de primire</x-invoice-text>
        <x-invoice-text x="436.3" y="743.5" bold>Total de plata:<br>(col.6+col.7)</x-invoice-text>
        @foreach ($vatRates as $rate)
            {{-- The rows share the space of the usual four. --}}
            <x-invoice-text x="378.5" :y="688.8 + $loop->index * 37.4 / ($loop->count - 1)">TVA {{ $percent($rate) }} %</x-invoice-text>
        @endforeach

        {{-- The totals are of the whole invoice, so they are only on its last page. --}}
        @if ($loop->last)
            <x-invoice-text x="517.5" y="674.5" size="7.95" align="right" bold>{{ $amount($invoice->stotalron) }}</x-invoice-text>
            <x-invoice-text x="578" y="674.5" size="7.95" align="right" bold>{{ $amount($invoice->tva) }}</x-invoice-text>
            @foreach ($vatRates as $rate)
                @if ($vat = $vatTotals->get($rate))
                    <x-invoice-text x="517.5" :y="688.8 + $loop->index * 37.4 / ($loop->count - 1)" align="right">{{ $amount($vat['valoare']) }}</x-invoice-text>
                    <x-invoice-text x="578" :y="688.8 + $loop->index * 37.4 / ($loop->count - 1)" align="right">{{ $amount($vat['tva']) }}</x-invoice-text>
                @endif
            @endforeach
            <x-invoice-text x="578" y="750.6" size="8.8" align="right" bold>{{ $amount($invoice->totalron) }}</x-invoice-text>
        @endif

        <x-invoice-text x="23.6" y="775" italic>20210212</x-invoice-text>
        <img src="{{ $asset('images/invoice-logo.jpg') }}" alt="" style="left: 162pt; top: 767.9pt; width: 42pt; height: 11pt;">
        <x-invoice-text x="248.3" y="774.3">Software developed by Acord Proexim Co. SRL &nbsp;www.acordnet.ro</x-invoice-text>
        <x-invoice-text x="528.7" y="774.3" italic>Page {{ $loop->iteration }} of {{ $loop->count }}</x-invoice-text>
    </div>
@endforeach
</body>
</html>
