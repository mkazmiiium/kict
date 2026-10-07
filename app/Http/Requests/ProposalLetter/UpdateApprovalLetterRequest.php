<?php

namespace App\Http\Requests\ProposalLetter;

use Illuminate\Foundation\Http\FormRequest;

class UpdateApprovalLetterRequest extends FormRequest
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
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_matric' => ['nullable', 'string', 'max:50'],
            'recipient_position' => ['nullable', 'string', 'max:255'],
            'society_name' => ['required', 'string', 'max:255'],
            'programme_name' => ['required', 'string', 'max:255'],
            'programme_date' => ['nullable', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'conditions' => ['required', 'string'],
        ];
    }
}
