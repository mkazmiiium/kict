<?php

namespace App\Http\Controllers\DDSDCE;

use App\Http\Controllers\Concerns\HandlesProposalLetterPdf;
use App\Http\Controllers\Controller;
use App\Models\ProposalLetter;
use Illuminate\Http\Request;

/**
 * One controller backs all 4 letter-type menus (Sponsorship, Invitation,
 * Appointment, Approval) — the type is injected via a route default
 * (see routes/web.php) rather than 4 near-identical controllers.
 */
class ProposalLetterController extends Controller
{
    use HandlesProposalLetterPdf;

    public function index(Request $request, string $type)
    {
        $search = $request->get('search');

        $letters = ProposalLetter::query()
            ->where('type', $type)
            ->with('proposal')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('reference_no', 'like', "%{$search}%")
                        ->orWhereHas('proposal', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('ddsdce.proposal-letters.index', [
            'letters' => $letters,
            'type' => $type,
            'label' => ProposalLetter::TYPES[$type]['label'],
            'search' => $search,
            'perPage' => $this->perPage($request),
        ]);
    }

    public function viewPdf(ProposalLetter $proposalLetter, string $type)
    {
        abort_unless($proposalLetter->type === $type, 404);

        return $this->buildLetterPdf($proposalLetter)->stream($this->letterPdfFilename($proposalLetter));
    }

    public function print(ProposalLetter $proposalLetter, string $type)
    {
        abort_unless($proposalLetter->type === $type, 404);

        return $this->buildLetterPdf($proposalLetter)->download($this->letterPdfFilename($proposalLetter));
    }
}
