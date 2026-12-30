<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * US-14 — email konfirmasi akun pelanggan.
 */
class VerifikasiEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $tautan) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Verifikasi email akun KolaboraEO');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verifikasi-email');
    }
}
