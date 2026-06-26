<?php

namespace Modules\LMS\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ClassroomInvitationMail extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $classroomName,
        public string $classroomCode,
        public string $position,
        public string $expiresAt,
        public string $invitationUrl,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('lms::invitations/mail.subject', ['classroom' => $this->classroomName]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.lms.classroom-invitation',
        );
    }

    public function failed(Throwable $exception): void
    {
        report($exception);
    }
}
