<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public bool $forManager = false) {}

    public function envelope(): Envelope
    {
        $subject = $this->forManager
            ? __('emails.new_order_subject', ['number' => $this->order->number])
            : (string) setting('mail.order_subject', __('emails.order_subject', ['number' => $this->order->number]));

        return new Envelope(subject: str_replace('{number}', $this->order->number, $subject));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.orders.placed',
            with: [
                'order' => $this->order->loadMissing('items'),
                'forManager' => $this->forManager,
            ],
        );
    }
}
