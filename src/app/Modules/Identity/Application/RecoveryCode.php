<?php

namespace App\Modules\Identity\Application;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class RecoveryCode extends Mailable
{
    public function __construct(public readonly string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('auth.recovery_title'));
    }

    public function content(): Content
    {
        return new Content(text: 'auth.recovery-mail');
    }
}
