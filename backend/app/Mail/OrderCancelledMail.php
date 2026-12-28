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
            subject: "Your Layered order {$this->order->order_number} is cancelled",
        );
    }

    public function content(): Content
    {
        $storefront = rtrim(config('app.frontend_url'), '/');

        return new Content(
            view: 'emails.order-cancelled',
            with: [
                'order' => $this->order,
                'firstName' => $this->order->firstName(),
                'refundsUrl' => "{$storefront}/policies#refunds",
                'menuUrl' => "{$storefront}/#menu",
            ],
        );
    }
}
