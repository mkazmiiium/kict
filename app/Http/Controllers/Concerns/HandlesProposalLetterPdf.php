<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ProposalLetter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/**
 * Shared between the DDSDCE-facing ProposalLetterController (which can also
 * edit) and the ICTSS-facing read-only letters view — both render the same
 * 4 letter-type PDFs from a ProposalLetter.
 */
trait HandlesProposalLetterPdf
{
    private function buildLetterPdf(ProposalLetter $proposalLetter)
    {
        $proposalLetter->load(['proposal', 'signatory']);

        $view = match ($proposalLetter->type) {
            'approval' => 'ddsdce.proposal-letters.approval-pdf',
            'invitation' => 'ddsdce.proposal-letters.invitation-pdf',
            'appointment' => 'ddsdce.proposal-letters.appointment-pdf',
            'sponsorship' => 'ddsdce.proposal-letters.sponsorship-pdf',
            default => 'ddsdce.proposal-letters.pdf',
        };

        $content = match ($proposalLetter->type) {
            'approval' => $proposalLetter->approvalContent(),
            'invitation' => $proposalLetter->invitationContent(),
            'appointment' => $proposalLetter->appointmentContent(),
            'sponsorship' => $proposalLetter->sponsorshipContent(),
            default => null,
        };

        $pdf = Pdf::loadView($view, [
            'letter' => $proposalLetter,
            'label' => ProposalLetter::TYPES[$proposalLetter->type]['label'],
            'content' => $content,
        ]);

        $pdf->setEncryption('', config('pdf.password'), ['print' => true]);

        return $pdf;
    }

    private function letterPdfFilename(ProposalLetter $proposalLetter): string
    {
        $reference = str_replace('/', '-', $proposalLetter->reference_no);

        return $reference.'-'.Str::slug($proposalLetter->proposal->name).'.pdf';
    }
}
