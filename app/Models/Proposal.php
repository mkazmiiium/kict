<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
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
        'programme_end_date',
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
            'programme_end_date' => 'date',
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

    /**
     * The last day of the programme — the end date when it runs over several
     * days, otherwise the start date (a one-day programme leaves it blank).
     */
    public function programmeEndDate(): ?Carbon
    {
        return $this->programme_end_date ?? $this->programme_date;
    }

    public function isMultiDay(): bool
    {
        return $this->programme_date && $this->programmeEndDate()->gt($this->programme_date);
    }

    /**
     * Every calendar day the programme runs, start to end inclusive — used to
     * label the agenda's day groups.
     */
    public function programmeDays(): array
    {
        if (! $this->programme_date) {
            return [];
        }

        return collect(CarbonPeriod::create($this->programme_date, $this->programmeEndDate()))
            ->map(fn (Carbon $day) => $day->copy())
            ->all();
    }

    /**
     * "12 Oct 2026" for a one-day programme, "12 Oct 2026 – 18 Oct 2026"
     * otherwise.
     */
    public function programmeDateLabel(string $format = 'd M Y'): ?string
    {
        if (! $this->programme_date) {
            return null;
        }

        return $this->isMultiDay()
            ? $this->programme_date->format($format).' – '.$this->programmeEndDate()->format($format)
            : $this->programme_date->format($format);
    }

    /**
     * 1-based position of a date within the programme ("Day 2"), counted from
     * the start date so a day with no agenda rows doesn't shift the rest.
     */
    public function programmeDayNumber(string $date): int
    {
        return (int) $this->programme_date->copy()->startOfDay()->diffInDays(Carbon::parse($date)->startOfDay()) + 1;
    }

    /**
     * Agenda rows grouped by programme day, in date order. Rows without a
     * date (saved before agenda rows carried one) fall under the first day.
     */
    public function scheduleByDay()
    {
        return $this->scheduleItems
            ->groupBy(fn ($item) => ($item->date ?? $this->programme_date)?->format('Y-m-d') ?? '')
            ->sortKeys();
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
     * The committee member whose position names them as manager ("Program
     * Manager" / "Programme Manager"), if the committee list has one.
     */
    public function programmeManager(): ?ProposalCommittee
    {
        return $this->committees->first(fn ($c) => stripos((string) $c->position, 'manager') !== false);
    }

    /**
     * Initial content for an approval letter, taken from this proposal's own
     * tables. The recipient is the committee's Programme Manager, and the
     * STADD Trust Fund amount comes from the expenditure subtotal.
     */
    public function approvalLetterDefaults(): array
    {
        $recipient = $this->programmeManager() ?? $this->committees->first();

        $staddAmount = collect($this->sourceOfFundsRows())->firstWhere('category', 'stadd_trust_fund')['amount'] ?? 0;

        return [
            'recipient_name' => $recipient?->name,
            'recipient_matric' => $recipient?->matric_no,
            'recipient_position' => $recipient?->position,
            'society_name' => "Information Communication Students' Society, ICTSS",
            'programme_name' => $this->name,
            'programme_date' => $this->programme_date?->format('Y-m-d'),
            'programme_end_date' => $this->programmeEndDate()?->format('Y-m-d'),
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
     * Initial content for a sponsorship letter — the Dean's approval for
     * ICTSS to seek sponsorship, addressed to the Deputy Dean SDCE as the
     * advisor. Programme, dates and venue come from this proposal.
     */
    public function sponsorshipLetterDefaults(): array
    {
        $deputyDean = Signatory::where('is_active', true)
            ->where('designation_en', 'Deputy Dean (Student Development and Community Engagement)')
            ->first();

        return [
            'recipient_salutation' => 'Dr',
            'recipient_name' => $deputyDean?->name ?? '',
            'recipient_lines' => "Deputy Dean Student Development and Community Engagement\nKulliyyah of Information and Communication Technology",
            'society_name' => "Information Communication Technology Students' Society (ICTSS)",
            'programme_title' => $this->name,
            'date_from' => $this->programme_date?->format('Y-m-d'),
            'date_to' => $this->programmeEndDate()?->format('Y-m-d'),
            'venue' => $this->venue ?: 'the Kulliyyah of Information and Communication Technology (KICT), International Islamic University Malaysia (IIUM)',
            'terms' => 'This approval is granted solely for the purpose of securing sponsorship to support the implementation of the programme. All sponsorship activities shall be conducted in accordance with the procedure and guidelines of sponsorship stipulated in the Guidelines and Procedures on Student Activities.',
            'cc_line' => 'Deputy Director, KICT',
        ];
    }

    /**
     * Initial content for an appointment letter. Covers both variants —
     * Programme Manager and Accompanying Lecturer — since DDSDCE picks
     * which one applies when editing; programme/venue/date come from this
     * proposal. The letter generated on approval is addressed to the
     * committee's Programme Manager; ones added later start blank, since
     * they're for other appointees (e.g. an accompanying lecturer).
     */
    public function appointmentLetterDefaults(bool $toProgrammeManager = false): array
    {
        $manager = $toProgrammeManager ? $this->programmeManager() : null;

        return [
            'appointment_type' => 'programme_manager',
            'recipient_salutation' => $manager ? 'Br/Sr' : 'Dr',
            'recipient_name' => $manager?->name ?? '',
            'recipient_lines' => "Kulliyyah of Information and Communication Technology\nInternational Islamic University Malaysia",
            'programme_title' => $this->name,
            'venue' => $this->venue,
            'effective_from' => $this->programme_date?->format('Y-m-d'),
            'effective_to' => $this->programmeEndDate()?->format('Y-m-d'),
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
