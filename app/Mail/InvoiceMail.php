<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Services\InvoicePdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;

/**
 * Email about a new order, with its invoice attached as PDF.
 */
abstract class InvoiceMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 5;

    /** Seconds to wait before trying again. */
    public int $backoff = 300;

    public function __construct(public Invoice $invoice) {}

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => app(InvoicePdf::class)->render($this->invoice), "{$this->invoice->nrfactspec}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
