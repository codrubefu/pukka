<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the client what was ordered.
 */
class OrderConfirmation extends InvoiceMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: "Comanda {$this->invoice->nrcmd} a fost înregistrată");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-confirmation', with: ['invoice' => $this->invoice->loadDetails()]);
    }
}
