<?php

namespace App\Http\Controllers\DDSDCE;

use App\Http\Controllers\Concerns\HandlesCreatableProposalLetters;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProposalLetter\UpdateInvitationLetterRequest;
use App\Models\Proposal;
use App\Models\ProposalLetter;
use App\Models\Signatory;
use Illuminate\Http\Request;

class InvitationLetterController extends Controller
{
    use HandlesCreatableProposalLetters;

    public function create(Request $request)
    {
        return $this->createSelectView($request, 'invitation');
    }

    public function store(Request $request, Proposal $proposal)
    {
        $letter = $this->storeLetterFor(
            $proposal,
            'invitation',
            $proposal->invitationLetterDefaults(),
            $this->deanSignatory()?->id,
            $request->user()->id
        );

        return redirect()->route('ddsdce.proposal-letters.invitation.edit', $letter)
            ->with('status', "New invitation letter {$letter->reference_no} created for \"{$proposal->name}\" — fill in the recipient and programme details below.");
    }

    public function edit(ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'invitation', 404);

        $proposalLetter->load(['proposal', 'signatory']);

        return view('ddsdce.proposal-letters.invitation-edit', [
            'letter' => $proposalLetter,
            'content' => $proposalLetter->invitationContent(),
            'dean' => $this->deanSignatory(),
        ]);
    }

    public function update(UpdateInvitationLetterRequest $request, ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'invitation', 404);

        $data = $request->validated();

        // Invitation letters are always signed by the Dean — not a free
        // choice on the form — so this is resolved server-side rather than
        // trusted from the submitted field.
        $deanId = $this->deanSignatory()?->id ?? $proposalLetter->signatory_id;

        $proposalLetter->update([
            'date' => $data['date'],
            'signatory_id' => $deanId,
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

    private function deanSignatory(): ?Signatory
    {
        return Signatory::where('is_active', true)->where('designation_en', 'Dean')->first();
    }
}
