<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('emails.status_subject', [
                'number' => $this->order->number,
                'status' => $this->order->statusEnum()->label(),
            ]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.status',
            with: ['order' => $this->order->loadMissing('items')],
        );
    }
}
