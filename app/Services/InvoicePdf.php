<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Prints an invoice from the ERP as a PDF document.
 */
class InvoicePdf
{
    /**
     * @return string The content of the PDF file
     */
    public function render(Invoice $invoice): string
    {
        return Pdf::setPaper('a4')
            // Embed only the used characters; the whole font would add over 1 MB to each email.
            ->setOption(['default_font' => 'DejaVu Sans', 'enable_font_subsetting' => true])
            ->loadView('pdf.invoice', ['invoice' => $invoice->loadDetails()])
            ->output();
    }
}
