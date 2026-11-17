<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProposalLetter extends Model
{
    use SoftDeletes;

    /**
     * Maps each letter type to its LetterType reference-numbering code and its
     * printed title — used both to auto-generate letters on proposal approval
     * and to drive the 4 DDSDCE menu pages (one per type).
     */
    public const TYPES = [
        'sponsorship' => ['code' => 'PROPOSAL_SPONSORSHIP', 'label' => 'Sponsorship Letter'],
        'invitation' => ['code' => 'PROPOSAL_INVITATION', 'label' => 'Invitation Letter'],
        'appointment' => ['code' => 'PROPOSAL_APPOINTMENT', 'label' => 'Appointment Letter'],
        'approval' => ['code' => 'PROPOSAL_APPROVAL', 'label' => 'Approval Letter'],
    ];

    protected $fillable = [
        'proposal_id',
        'type',
        'reference_no',
        'letter_type_id',
        'date',
        'body_text',
        'content',
        'signatory_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'content' => 'array',
        ];
    }

    /**
     * Approval letters carry their editable details in `content`; rows created
     * before that column existed fall back to values derived from the proposal.
     */
    public function approvalContent(): array
    {
        return $this->content ?? $this->proposal->approvalLetterDefaults();
    }

    /**
     * Invitation letters carry their editable details in `content`; rows
     * created before that column existed fall back to values derived from
     * the proposal.
     */
    public function invitationContent(): array
    {
        return $this->content ?? $this->proposal->invitationLetterDefaults();
    }

    /**
     * Appointment letters carry their editable details in `content`; rows
     * created before that column existed fall back to values derived from
     * the proposal.
     */
    public function appointmentContent(): array
    {
        return $this->content ?? $this->proposal->appointmentLetterDefaults();
    }

    /**
     * Sponsorship letters carry their editable details in `content`; rows
     * created before that column existed fall back to values derived from
     * the proposal.
     */
    public function sponsorshipContent(): array
    {
        return $this->content ?? $this->proposal->sponsorshipLetterDefaults();
    }

    /**
     * "12–18 October 2026" style programme dates, collapsing the shared
     * month/year when the range stays within one. With $preposition it reads
     * as part of a sentence ("on …" / "from …", as in the sponsorship letter);
     * without, it suits a table cell (as in the approval letter).
     */
    public static function formatDateRange(?string $from, ?string $to, bool $preposition = true): ?string
    {
        if (! $from) {
            return null;
        }

        $start = Carbon::parse($from);
        $end = $to ? Carbon::parse($to) : $start;

        if ($start->isSameDay($end)) {
            return ($preposition ? 'on ' : '').$start->format('jS F Y');
        }

        $lead = $preposition ? 'from ' : '';

        if ($start->isSameMonth($end)) {
            return $lead.$start->format('j').'–'.$end->format('j F Y');
        }

        if ($start->isSameYear($end)) {
            return $lead.$start->format('j F').' – '.$end->format('j F Y');
        }

        return $lead.$start->format('j F Y').' – '.$end->format('j F Y');
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function signatory(): BelongsTo
    {
        return $this->belongsTo(Signatory::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
