<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Proposal extends Model
{
    use SoftDeletes;

    /**
     * Maps each expenditure category to its Source of Funds label and the
     * running "Financial Implication" total — used to derive the read-only
     * Source of Funds table and total from the editable expenditure tables.
     */
    public const BUDGET_CATEGORIES = [
        'stadd_trust_fund' => 'STADD Trust Fund, S-173-0001',
        'student_activities_programme' => 'Student Activities Programme, B52201',
        'sponsorships_participants_fee' => 'Sponsorships/Participants Fee',
    ];

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'make_correction' => 'Make Correction',
    ];

    public const STATUS_BADGES = [
        'draft' => 'bg-label-secondary',
        'under_review' => 'bg-label-info',
        'approved' => 'bg-label-success',
        'make_correction' => 'bg-label-warning',
    ];

    protected $fillable = [
        'name',
        'society_term_id',
        'introduction',
        'background',
        'objectives',
        'impact_sustainability',
        'impact_care_compassion',
        'impact_respect',
        'impact_innovation',
        'impact_prosperity',
        'impact_trust',
        'programme_date',
        'venue',
        'organizer',
        'participants',
        'no_budget_required',
        'financial_implication_amount',
        'funding_source',
        'prepared_by_name',
        'prepared_by_position',
        'prepared_by_date',
        'checked_by_signatory_proposal_id',
        'reviewed_by_signatory_id',
        'recommended_by_signatory_proposal_id',
        'approved_by_signatory_proposal_id',
        'status',
        'ddsdce_remark',
        'final_document_path',
        'final_document_original_filename',
        'final_document_uploaded_by',
        'final_document_uploaded_at',
        'needs_sponsorship_letter',
        'needs_invitation_letter',
        'needs_appointment_letter',
        'needs_approval_letter',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'no_budget_required' => 'boolean',
            'needs_sponsorship_letter' => 'boolean',
            'needs_invitation_letter' => 'boolean',
            'needs_appointment_letter' => 'boolean',
            'needs_approval_letter' => 'boolean',
            'financial_implication_amount' => 'decimal:2',
            'final_document_uploaded_at' => 'datetime',
            'programme_date' => 'date',
            'prepared_by_date' => 'date',
        ];
    }

    public function societyTerm(): BelongsTo
    {
        return $this->belongsTo(SocietyTerm::class);
    }

    public function scheduleItems(): HasMany
    {
        return $this->hasMany(ProposalScheduleItem::class)->orderBy('sort_order');
    }

    public function committees(): HasMany
    {
        return $this->hasMany(ProposalCommittee::class)->orderBy('sort_order');
    }

    public function budgetItems(): HasMany
    {
        return $this->hasMany(ProposalBudgetItem::class)->orderBy('sort_order');
    }

    /**
     * The read-only "Source of Funds" rows — one per expenditure category,
     * each amount being that category's expenditure subtotal. Always derived
     * live from the expenditure tables rather than stored, so it can never
     * drift out of sync with them.
     */
    public function sourceOfFundsRows(): array
    {
        $totals = $this->budgetItems
            ->groupBy('category')
            ->map(fn ($items) => $items->sum('amount'));

        return collect(self::BUDGET_CATEGORIES)
            ->map(fn ($label, $category) => [
                'category' => $category,
                'particular' => $label,
                'amount' => (float) ($totals[$category] ?? 0),
            ])
            ->values()
            ->all();
    }

    public function sourceOfFundsTotal(): float
    {
        return array_sum(array_column($this->sourceOfFundsRows(), 'amount'));
    }

    /**
     * ICTSS loses edit access once DDSDCE has approved the proposal.
     */
    public function isEditableByIctss(): bool
    {
        return $this->status !== 'approved';
    }

    /**
     * Initial content for an approval letter, taken from this proposal's own
     * tables. The recipient is the committee's Programme Manager, and the
     * STADD Trust Fund amount comes from the expenditure subtotal.
     */
    public function approvalLetterDefaults(): array
    {
        $recipient = $this->committees->first(fn ($c) => stripos((string) $c->position, 'manager') !== false)
            ?? $this->committees->first();

        $staddAmount = collect($this->sourceOfFundsRows())->firstWhere('category', 'stadd_trust_fund')['amount'] ?? 0;

        return [
            'recipient_name' => $recipient?->name,
            'recipient_matric' => $recipient?->matric_no,
            'recipient_position' => $recipient?->position,
            'society_name' => "Information Communication Students' Society, ICTSS",
            'programme_name' => $this->name,
            'programme_date' => $this->programme_date?->format('Y-m-d'),
            'venue' => $this->venue,
            'conditions' => [
                'Appointment of Deputy Dean SDCE as advisor.',
                'RM '.number_format($staddAmount, 2).' from the STADD Trust Fund.',
                'Any changes in the programme should be submitted in writing to the Kulliyyah (except when the programme is postponed, in which case the proposal must be resubmitted for a second approval).',
                'Any correspondence (letters) to outsiders must be through the Kulliyyah.',
                'The programme report form and financial report must be submitted to the Kulliyyah office within two (2) weeks after the completion of the programme.',
                'No funds shall be collected or managed by the student committee without prior approval and compliance with University’s financial procedures.',
                'The advisor is empowered to supervise and stop the programme if it deviates from the approved proposal submitted if the programme becomes detrimental to the image of the University.',
            ],
        ];
    }

    /**
     * Initial content for an invitation letter. Programme, organiser, date
     * and venue come from this proposal; the recipient is an outside speaker
     * with no record in the system, so those fields start blank for DDSDCE
     * to fill in on the edit form.
     */
    public function invitationLetterDefaults(): array
    {
        return [
            'recipient_salutation' => 'Dr',
            'recipient_name' => '',
            'recipient_position' => '',
            'programme_title' => $this->name,
            'organizer' => $this->organizer,
            'event_date' => $this->programme_date?->format('Y-m-d'),
            'event_time' => '',
            'venue' => $this->venue,
            'description' => '',
            'closing_note' => 'Your expertise and insights will be highly valuable in ensuring the success of the programme and in guiding the participants throughout the event.',
            'cc_line' => 'Deputy Director, KICT',
        ];
    }

    /**
     * Initial content for an appointment letter. Covers both variants —
     * Programme Manager and Accompanying Lecturer — since DDSDCE picks
     * which one applies when editing; programme/venue/date come from this
     * proposal, the appointee has no record in the system so starts blank.
     */
    public function appointmentLetterDefaults(): array
    {
        return [
            'appointment_type' => 'programme_manager',
            'recipient_salutation' => 'Dr',
            'recipient_name' => '',
            'recipient_lines' => "Kulliyyah of Information and Communication Technology\nInternational Islamic University Malaysia",
            'programme_title' => $this->name,
            'venue' => $this->venue,
            'effective_from' => $this->programme_date?->format('Y-m-d'),
            'effective_to' => $this->programme_date?->format('Y-m-d'),
            'event_date' => $this->programme_date?->format('Y-m-d'),
            'participant_count' => $this->participants,
            'notes' => self::appointmentNotesDefaults()['programme_manager'],
            'cc_line' => "Deputy Dean (Student Development and Community Engagement), KICT\nDeputy Director, KICT\nHead of Department Computer Science, KICT",
        ];
    }

    /**
     * The "Body Paragraphs" boilerplate for each appointment type — shared
     * between the server-side default and the edit form's JS, which swaps
     * the notes textarea to match whenever the Appointment Type is changed.
     */
    public static function appointmentNotesDefaults(): array
    {
        return [
            'programme_manager' => "As programme manager, you are responsible for overseeing the planning, coordination, and implementation of the programme, including managing logistics and ensuring all activities are carried out in accordance with the approved proposal.\n\nPlease ensure that all necessary documentation and reports related to the programme are properly prepared and submitted to the office upon completion.\n\nWe appreciate your willingness to accept this appointment and your commitment to supporting the success of this programme.",
            'accompanying_lecturer' => 'Your support is greatly appreciated.',
        ];
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProposalAttachment::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(ProposalLetter::class);
    }

    /**
     * The letter-type keys (from ProposalLetter::TYPES) DDSDCE has ticked for
     * this proposal — generated automatically once the proposal is approved.
     */
    public function neededLetterTypes(): array
    {
        return array_keys(array_filter([
            'sponsorship' => $this->needs_sponsorship_letter,
            'invitation' => $this->needs_invitation_letter,
            'appointment' => $this->needs_appointment_letter,
            'approval' => $this->needs_approval_letter,
        ]));
    }

    public function checkedBySignatory(): BelongsTo
    {
        return $this->belongsTo(SignatoryProposal::class, 'checked_by_signatory_proposal_id');
    }

    public function reviewedBySignatory(): BelongsTo
    {
        return $this->belongsTo(Signatory::class, 'reviewed_by_signatory_id');
    }

    public function recommendedBySignatory(): BelongsTo
    {
        return $this->belongsTo(SignatoryProposal::class, 'recommended_by_signatory_proposal_id');
    }

    public function approvedBySignatory(): BelongsTo
    {
        return $this->belongsTo(SignatoryProposal::class, 'approved_by_signatory_proposal_id');
    }

    public function finalDocumentUploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'final_document_uploaded_by');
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
