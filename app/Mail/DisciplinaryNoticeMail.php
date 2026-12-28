<?php

namespace App\Mail;

use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordPhoto;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class DisciplinaryNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public const SUBJECT = 'Disciplinary Notice - Action Required Within 14 Days';

    public function __construct(public DisciplinaryRecord $disciplinaryRecord) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::SUBJECT);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.disciplinary.notice',
            with: ['salutationTitle' => $this->disciplinaryRecord->student->salutationTitle()],
        );
    }

    /**
     * The photo evidence recorded with the case, attached as files.
     */
    public function attachments(): array
    {
        return $this->disciplinaryRecord->photos
            ->filter(fn (DisciplinaryRecordPhoto $photo) => Storage::disk('public')->exists($photo->path))
            ->values()
            ->map(fn (DisciplinaryRecordPhoto $photo, int $i) => Attachment::fromStorageDisk('public', $photo->path)
                ->as(sprintf('photo-evidence-%d.%s', $i + 1, pathinfo($photo->path, PATHINFO_EXTENSION))))
            ->all();
    }
}
