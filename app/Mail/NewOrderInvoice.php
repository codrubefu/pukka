<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sends the invoice of a new order to the admins.
 */
class NewOrderInvoice extends InvoiceMail
{
    /**
     * @param  string|null  $clientEmail  Where the client was emailed, if anywhere
     */
    public function __construct(Invoice $invoice, public ?string $clientEmail)
    {
        parent::__construct($invoice);
    }

    public function envelope(): Envelope
    {
        $client = $this->invoice->loadDetails()->client;

        return new Envelope(subject: "Comandă nouă {$this->invoice->nrcmd} - {$client->fullName()}");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-order-invoice', with: ['invoice' => $this->invoice->loadDetails()]);
    }
}
