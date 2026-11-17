<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Proposal;
use App\Models\ProposalLetter;
use App\Services\LetterNumberingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shared between InvitationLetterController and AppointmentLetterController —
 * the only two letter types DDSDCE can add on top of the one generated
 * automatically on Accept (multiple speakers / multiple appointees per
 * proposal). Sponsorship and Approval stay auto-only.
 */
trait HandlesCreatableProposalLetters
{
    private function createSelectView(Request $request, string $type): View
    {
        $search = $request->get('search');

        $proposals = Proposal::query()
            ->where('status', '!=', 'draft')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('venue', 'like', "%{$search}%")
                        ->orWhere('organizer', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('ddsdce.proposal-letters.create-select', [
            'proposals' => $proposals,
            'type' => $type,
            'label' => ProposalLetter::TYPES[$type]['label'],
            'search' => $search,
            'perPage' => $this->perPage($request),
        ]);
    }

    private function storeLetterFor(Proposal $proposal, string $type, array $content, ?int $signatoryId, int $userId): ProposalLetter
    {
        $numbered = app(LetterNumberingService::class)->generate(ProposalLetter::TYPES[$type]['code']);

        return ProposalLetter::create([
            'proposal_id' => $proposal->id,
            'type' => $type,
            'reference_no' => $numbered['reference_no'],
            'letter_type_id' => $numbered['letter_type_id'],
            'date' => now(),
            'body_text' => '',
            'content' => $content,
            'signatory_id' => $signatoryId,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }
}
