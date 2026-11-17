<?php

namespace App\Http\Controllers\DDSDCE;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProposalLetter\UpdateSponsorshipLetterRequest;
use App\Models\ProposalLetter;
use App\Models\Signatory;

class SponsorshipLetterController extends Controller
{
    public function edit(ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'sponsorship', 404);

        $proposalLetter->load(['proposal', 'signatory']);

        return view('ddsdce.proposal-letters.sponsorship-edit', [
            'letter' => $proposalLetter,
            'content' => $proposalLetter->sponsorshipContent(),
            'dean' => $this->deanSignatory(),
        ]);
    }

    public function update(UpdateSponsorshipLetterRequest $request, ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'sponsorship', 404);

        $data = $request->validated();

        // Sponsorship letters are always signed by the Dean — not a free
        // choice on the form — so this is resolved server-side rather than
        // trusted from the submitted field.
        $deanId = $this->deanSignatory()?->id ?? $proposalLetter->signatory_id;

        $proposalLetter->update([
            'date' => $data['date'],
            'signatory_id' => $deanId,
            'content' => [
                'recipient_salutation' => $data['recipient_salutation'],
                'recipient_name' => $data['recipient_name'],
                'recipient_lines' => $data['recipient_lines'] ?? null,
                'society_name' => $data['society_name'],
                'programme_title' => $data['programme_title'],
                'date_from' => $data['date_from'] ?? null,
                'date_to' => $data['date_to'] ?? null,
                'venue' => $data['venue'] ?? null,
                'terms' => $data['terms'] ?? null,
                'cc_line' => $data['cc_line'] ?? null,
            ],
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('ddsdce.proposal-letters.sponsorship.index')
            ->with('status', "Sponsorship letter {$proposalLetter->reference_no} updated.");
    }

    private function deanSignatory(): ?Signatory
    {
        return Signatory::where('is_active', true)->where('designation_en', 'Dean')->first();
    }
}
