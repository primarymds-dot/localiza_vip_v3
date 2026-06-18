<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SendCodigo extends Mailable
{
    use Queueable, SerializesModels;

    protected $data;
    protected $codigo;
    /**
     * Create a new message instance.
     */
    public function __construct($data, $codigo)
    {
        $this->data = $data;
        $this->codigo = $codigo;
    }

    public function build()
    {
        return $this->subject('Poup Tempo - Código de verificação')->markdown('emails.codigo')->with(['data' => $this->data, 'codigo' => $this->codigo]);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Código de verificação',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'view.codigo',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
