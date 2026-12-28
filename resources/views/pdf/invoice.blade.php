@php
    $seller = $invoice->company;
    $buyer = $invoice->client;
    $amount = fn (string $value, int $decimals = 2): string => number_format((float) $value, $decimals, ',', '.');
    $percent = fn (string $rate): string => rtrim(rtrim(number_format((float) $rate * 100, 2, ',', ''), '0'), ',').'%';
@endphp
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $invoice->nrfactspec }}</title>
    <style>
        @page { margin: 15mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; line-height: 1.35; color: #1a1a1a; }
        h1 { margin: 0 0 2mm; font-size: 18pt; }
        h2 { margin: 0 0 1mm; font-size: 8pt; text-transform: uppercase; color: #666; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        .meta { margin-bottom: 8mm; }
        .parties { margin-bottom: 8mm; }
        .parties td { width: 50%; padding-right: 6mm; }
        .name { font-weight: bold; font-size: 10pt; }
        .lines thead { display: table-header-group; }
        .lines tr { page-break-inside: avoid; }
        .lines th { padding: 2mm 1.5mm; font-size: 8pt; border-bottom: 1pt solid #1a1a1a; }
        .lines td { padding: 1.8mm 1.5mm; border-bottom: 0.5pt solid #ccc; }
        .number { text-align: right; white-space: nowrap; }
        .totals { width: 60%; margin: 6mm 0 0 40%; page-break-inside: avoid; }
        .totals th, .totals td { padding: 1.2mm 1.5mm; }
        .totals .due td { font-weight: bold; font-size: 11pt; border-top: 1pt solid #1a1a1a; }
        .note { margin-top: 8mm; }
    </style>
</head>
<body>
    <h1>Factura {{ $invoice->nrfactspec }}</h1>
    <div class="meta">
        Data emiterii: {{ $invoice->datafact->format('d.m.Y') }}<br>
        Data scadenței: {{ $invoice->datascad->format('d.m.Y') }}<br>
        Comanda: {{ $invoice->nrcmd }}
    </div>

    <table class="parties">
        <tr>
            <td>
                <h2>Furnizor</h2>
                <div class="name">{{ $seller->den }}</div>
                CUI: {{ $seller->cnpcui }}<br>
                @if (filled($seller->nrc)) Reg. com.: {{ $seller->nrc }}<br> @endif
                @if (filled($seller->capitalsoc)) Capital social: {{ $seller->capitalsoc }} RON<br> @endif
                {{ collect([$seller->adresa1, $seller->oras, $seller->judet])->filter()->implode(', ') }}<br>
                @if (filled($seller->tel)) Tel.: {{ $seller->tel }}<br> @endif
                @if (filled($seller->email)) Email: {{ $seller->email }}<br> @endif
                @if (filled($seller->iban1)) IBAN: {{ $seller->iban1 }}<br>{{ $seller->banca1 }} @endif
            </td>
            <td>
                <h2>Cumpărător</h2>
                <div class="name">{{ $buyer->fullName() }}</div>
                @if ($buyer->hasTaxNumber()) {{ $buyer->pj ? 'CUI' : 'CNP' }}: {{ $buyer->cnpcui }}<br> @endif
                @if (filled($buyer->nrc)) Reg. com.: {{ $buyer->nrc }}<br> @endif
                {{ collect([$buyer->adresa1, $buyer->oras, $buyer->county?->den])->filter()->implode(', ') }}<br>
                @if (filled($invoice->adrliv)) Adresa de livrare: {{ $invoice->adrliv }} @endif
            </td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>Nr.</th>
                <th>Produs</th>
                <th>UM</th>
                <th class="number">Cantitate</th>
                <th class="number">Preț fără TVA</th>
                <th class="number">Cota TVA</th>
                <th class="number">Valoare</th>
                <th class="number">TVA</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->art }}</td>
                    <td>{{ $item->um }}</td>
                    <td class="number">{{ $item->printedQuantity() }}</td>
                    <td class="number">{{ $amount($item->preturon, 4) }}</td>
                    <td class="number">{{ $percent($item->cotatva) }}</td>
                    <td class="number">{{ $amount($item->valoare) }}</td>
                    <td class="number">{{ $amount($item->tva) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <th></th>
            <th class="number">Bază (RON)</th>
            <th class="number">TVA (RON)</th>
        </tr>
        @foreach ($invoice->vatTotals() as $vat)
            <tr>
                <td>TVA {{ $percent($vat['cotatva']) }}</td>
                <td class="number">{{ $amount($vat['valoare']) }}</td>
                <td class="number">{{ $amount($vat['tva']) }}</td>
            </tr>
        @endforeach
        <tr>
            <td>Total</td>
            <td class="number">{{ $amount($invoice->stotalron) }}</td>
            <td class="number">{{ $amount($invoice->tva) }}</td>
        </tr>
        <tr class="due">
            <td>Total de plată</td>
            <td class="number" colspan="2">{{ $amount($invoice->totalron) }} RON</td>
        </tr>
    </table>

    @if ($seller->tvainc)
        <div class="note">TVA la încasare</div>
    @endif
</body>
</html>
