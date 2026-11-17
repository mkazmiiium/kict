<?php

namespace App\Http\Requests\ProposalLetter;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSponsorshipLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'recipient_salutation' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_lines' => ['nullable', 'string'],
            'society_name' => ['required', 'string', 'max:255'],
            'programme_title' => ['required', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'venue' => ['nullable', 'string', 'max:255'],
            'terms' => ['nullable', 'string'],
            'cc_line' => ['nullable', 'string'],
        ];
    }
}
