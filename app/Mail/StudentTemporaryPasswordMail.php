<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentTemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $temporaryPassword) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kata sandi sementara akun mahasiswa');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.student-temporary-password',
            with: ['temporaryPassword' => $this->temporaryPassword],
        );
    }
}
