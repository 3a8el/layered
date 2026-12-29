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
            subject: __('Almost There! Order :number', ['number' => $this->order->orderNumberForText()]),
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
                    __('Hi! Here\'s my payment receipt for order :number.', ['number' => $this->order->orderNumberForText()])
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
