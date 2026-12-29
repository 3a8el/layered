<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/* Sent to the customer when an order is switched to "Cancelled". */
class OrderCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        //
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Your Layered order :number is cancelled', ['number' => $this->order->orderNumberForText()]),
        );
    }

    public function content(): Content
    {
        $storefront = rtrim(config('app.frontend_url'), '/');
        // Opens the site in the email's language.
        $lang = app()->isLocale('ar') ? '?lang=ar' : '';

        return new Content(
            view: 'emails.order-cancelled',
            with: [
                'order' => $this->order,
                'firstName' => $this->order->firstName(),
                'refundsUrl' => "{$storefront}/policies{$lang}#refunds",
                'menuUrl' => "{$storefront}/{$lang}#menu",
            ],
        );
    }
}
