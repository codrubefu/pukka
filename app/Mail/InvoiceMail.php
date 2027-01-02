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
 * Email about a new order, with its invoice attached as PDF. An in-shop order has no
 * invoice in the ERP: its invoice is not saved and nothing is attached.
 */
abstract class InvoiceMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels {
        getSerializedPropertyValue as private getSerializedModelValue;
    }

    public int $tries = 5;

    /** Seconds to wait before trying again. */
    public int $backoff = 300;

    public function __construct(public Invoice $invoice) {}

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->invoice->exists) {
            return [];
        }

        return [
            Attachment::fromData(fn (): string => app(InvoicePdf::class)->render($this->invoice), "{$this->invoice->nrfactspec}.pdf")
                ->withMime('application/pdf'),
        ];
    }

    /**
     * An unsaved invoice cannot be read again by the worker, so it is queued whole.
     */
    protected function getSerializedPropertyValue(mixed $value, $withRelations = true): mixed
    {
        return $value instanceof Invoice && ! $value->exists
            ? $value
            : $this->getSerializedModelValue($value, $withRelations);
    }
}
