<?php

namespace App\Http\Requests\ProposalLetter;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvitationLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'signatory_id' => ['required', 'exists:signatories,id'],
            'recipient_salutation' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_position' => ['nullable', 'string', 'max:255'],
            'programme_title' => ['required', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'event_date' => ['nullable', 'date'],
            'event_time' => ['nullable', 'string', 'max:100'],
            'venue' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'closing_note' => ['nullable', 'string'],
            'cc_line' => ['nullable', 'string'],
        ];
    }
}
