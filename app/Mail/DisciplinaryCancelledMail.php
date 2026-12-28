<?php

namespace App\Mail;

use App\Models\DisciplinaryRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DisciplinaryCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public const SUBJECT = 'Disciplinary Notice - Case Closed';

    public function __construct(public DisciplinaryRecord $disciplinaryRecord) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::SUBJECT);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.disciplinary.cancelled',
            with: ['salutationTitle' => $this->disciplinaryRecord->student->salutationTitle()],
        );
    }
}
