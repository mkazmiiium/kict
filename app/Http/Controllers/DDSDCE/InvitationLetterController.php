<?php

namespace App\Http\Controllers\DDSDCE;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProposalLetter\UpdateInvitationLetterRequest;
use App\Models\ProposalLetter;
use App\Models\Signatory;

class InvitationLetterController extends Controller
{
    public function edit(ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'invitation', 404);

        $proposalLetter->load('proposal');

        return view('ddsdce.proposal-letters.invitation-edit', [
            'letter' => $proposalLetter,
            'content' => $proposalLetter->invitationContent(),
            'signatories' => Signatory::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateInvitationLetterRequest $request, ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'invitation', 404);

        $data = $request->validated();

        $proposalLetter->update([
            'date' => $data['date'],
            'signatory_id' => $data['signatory_id'],
            'content' => [
                'recipient_salutation' => $data['recipient_salutation'],
                'recipient_name' => $data['recipient_name'],
                'recipient_position' => $data['recipient_position'] ?? null,
                'programme_title' => $data['programme_title'],
                'organizer' => $data['organizer'] ?? null,
                'event_date' => $data['event_date'] ?? null,
                'event_time' => $data['event_time'] ?? null,
                'venue' => $data['venue'] ?? null,
                'description' => $data['description'] ?? null,
                'closing_note' => $data['closing_note'] ?? null,
                'cc_line' => $data['cc_line'] ?? null,
            ],
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('ddsdce.proposal-letters.invitation.index')
            ->with('status', "Invitation letter {$proposalLetter->reference_no} updated.");
    }
}
