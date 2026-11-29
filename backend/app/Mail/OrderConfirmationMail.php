<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        //
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Almost There! Order {$this->order->order_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-confirmation',
            with: [
                'order' => $this->order,
                'amountDueNow' => (int) round($this->order->total * 0.5),
                'instapayLink' => 'https://ipn.eg/S/layered/instapay/1TIVRw',
                'whatsappLink' => 'https://wa.me/201041988383?text='.rawurlencode(
                    "Hi! Here's my payment receipt for order {$this->order->order_number}."
                ),
                // Customer accounts are switched off on the storefront for
                // now, so there's no profile page to link to. Set this back
                // to rtrim(config('app.frontend_url'), '/').'/profile#orders'
                // when they return.
                'viewOrderUrl' => null,
            ],
        );
    }
}
