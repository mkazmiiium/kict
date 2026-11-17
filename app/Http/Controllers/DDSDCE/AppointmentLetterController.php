<?php

namespace App\Http\Controllers\DDSDCE;

use App\Http\Controllers\Concerns\HandlesCreatableProposalLetters;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProposalLetter\UpdateAppointmentLetterRequest;
use App\Models\Proposal;
use App\Models\ProposalLetter;
use App\Models\Signatory;
use Illuminate\Http\Request;

class AppointmentLetterController extends Controller
{
    use HandlesCreatableProposalLetters;

    public function create(Request $request)
    {
        return $this->createSelectView($request, 'appointment');
    }

    public function store(Request $request, Proposal $proposal)
    {
        $letter = $this->storeLetterFor(
            $proposal,
            'appointment',
            $proposal->appointmentLetterDefaults(),
            $this->deanSignatory()?->id,
            $request->user()->id
        );

        return redirect()->route('ddsdce.proposal-letters.appointment.edit', $letter)
            ->with('status', "New appointment letter {$letter->reference_no} created for \"{$proposal->name}\" — fill in the appointee and programme details below.");
    }

    public function edit(ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'appointment', 404);

        $proposalLetter->load(['proposal', 'signatory']);

        return view('ddsdce.proposal-letters.appointment-edit', [
            'letter' => $proposalLetter,
            'content' => $proposalLetter->appointmentContent(),
            'dean' => $this->deanSignatory(),
        ]);
    }

    public function update(UpdateAppointmentLetterRequest $request, ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'appointment', 404);

        $data = $request->validated();

        // Appointment letters are always signed by the Dean — not a free
        // choice on the form — so this is resolved server-side rather than
        // trusted from the submitted field.
        $deanId = $this->deanSignatory()?->id ?? $proposalLetter->signatory_id;

        $proposalLetter->update([
            'date' => $data['date'],
            'signatory_id' => $deanId,
            'content' => [
                'appointment_type' => $data['appointment_type'],
                'recipient_salutation' => $data['recipient_salutation'],
                'recipient_name' => $data['recipient_name'],
                'recipient_lines' => $data['recipient_lines'] ?? null,
                'programme_title' => $data['programme_title'],
                'venue' => $data['venue'] ?? null,
                'effective_from' => $data['effective_from'] ?? null,
                'effective_to' => $data['effective_to'] ?? null,
                'event_date' => $data['event_date'] ?? null,
                'participant_count' => $data['participant_count'] ?? null,
                'notes' => $data['notes'] ?? null,
                'cc_line' => $data['cc_line'] ?? null,
            ],
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('ddsdce.proposal-letters.appointment.index')
            ->with('status', "Appointment letter {$proposalLetter->reference_no} updated.");
    }

    private function deanSignatory(): ?Signatory
    {
        return Signatory::where('is_active', true)->where('designation_en', 'Dean')->first();
    }
}
