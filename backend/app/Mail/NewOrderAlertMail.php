<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/* Tells the shop about a new website order. Goes to Setting::orderAlertEmail(). */
class NewOrderAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        //
    }

    public function envelope(): Envelope
    {
        $when = $this->order->delivery_date->format('D, M j');
        $total = number_format($this->order->total);

        return new Envelope(
            // So "Reply" writes to the customer.
            replyTo: [new Address($this->order->delivery_email, $this->order->delivery_name ?? '')],
            subject: "New order for {$when}, {$this->order->delivery_time_slot} · EGP {$total}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-order-alert',
            with: [
                'order' => $this->order,
                'deposit' => (int) round($this->order->total * 0.5),
                'dashboardUrl' => rtrim(config('app.url'), '/')."/admin/orders/{$this->order->id}/edit",
                'phoneDigits' => preg_replace('/^0(?=1)/', '20', preg_replace('/\D/', '', $this->order->delivery_phone)),
            ],
        );
    }
}
