<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SendRecuperacaoSenha extends Mailable
{
    use Queueable, SerializesModels;

    protected $data;
    protected $senha;
    /**
     * Create a new message instance.
     */
    public function __construct($data, $senha)
    {
        $this->data = $data;
        $this->senha = $senha;
    }


    public function build()
    {
        return $this->subject('Poup Tempo - Recuperação de senha')->markdown('emails.recuperacao')->with(['data' => $this->data, 'senha' => $this->senha]);
    }
    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Poup Tempo',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.recuperacao',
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
