<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SystemErrorAlertMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public array $alertData)
    {
    }

    public function envelope(): Envelope
    {
        $shortException = class_basename($this->alertData['exception_class'] ?? 'Throwable');
        $target = $this->alertData['subject_target'] ?? 'unknown';
        $file = basename((string) ($this->alertData['file'] ?? 'unknown'));
        $line = (int) ($this->alertData['line'] ?? 0);

        return new Envelope(
            subject: "[KAMERAKITA BUG] {$shortException} | {$target} ({$file}:{$line})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.system-error-alert',
            with: [
                'alert' => $this->alertData,
            ],
        );
    }
}
