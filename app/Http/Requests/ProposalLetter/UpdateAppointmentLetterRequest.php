<?php

namespace App\Http\Requests\ProposalLetter;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'appointment_type' => ['required', 'in:programme_manager,accompanying_lecturer'],
            'recipient_salutation' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_lines' => ['nullable', 'string'],
            'programme_title' => ['required', 'string', 'max:255'],
            'venue' => ['nullable', 'string', 'max:255'],
            'effective_from' => ['nullable', 'date'],
            'effective_to' => ['nullable', 'date'],
            'event_date' => ['nullable', 'date'],
            'participant_count' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'cc_line' => ['nullable', 'string'],
        ];
    }
}
