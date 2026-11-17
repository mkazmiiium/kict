<?php

namespace App\Http\Controllers\DDSDCE;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProposalLetter\UpdateApprovalLetterRequest;
use App\Models\ProposalLetter;
use App\Models\Signatory;

class ApprovalLetterController extends Controller
{
    public function edit(ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'approval', 404);

        $proposalLetter->load('proposal');

        return view('ddsdce.proposal-letters.approval-edit', [
            'letter' => $proposalLetter,
            'content' => $proposalLetter->approvalContent(),
            'signatories' => Signatory::where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateApprovalLetterRequest $request, ProposalLetter $proposalLetter)
    {
        abort_unless($proposalLetter->type === 'approval', 404);

        $data = $request->validated();

        $conditions = collect(preg_split('/\R/', $data['conditions']))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        $proposalLetter->update([
            'date' => $data['date'],
            'signatory_id' => $data['signatory_id'],
            'content' => [
                'recipient_name' => $data['recipient_name'],
                'recipient_matric' => $data['recipient_matric'] ?? null,
                'recipient_position' => $data['recipient_position'] ?? null,
                'society_name' => $data['society_name'],
                'programme_name' => $data['programme_name'],
                'programme_date' => $data['programme_date'] ?? null,
                'programme_end_date' => $data['programme_end_date'] ?? null,
                'venue' => $data['venue'] ?? null,
                'conditions' => $conditions,
            ],
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('ddsdce.proposal-letters.approval.index')
            ->with('status', "Approval letter {$proposalLetter->reference_no} updated.");
    }
}
