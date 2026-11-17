<?php

namespace App\Http\Requests\AcademicSession;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'semester' => [
                'required',
                'integer',
                Rule::in([1, 2, 3]),
                Rule::unique('academic_sessions', 'semester')
                    ->where('academic_year', $this->input('academic_year'))
                    ->ignore($this->route('academicSession')),
            ],
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/', $this->consecutiveYears()],
            'start_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'semester.unique' => 'This semester already exists for the selected academic year.',
            'academic_year.regex' => 'Academic year must be in the format YYYY/YYYY, e.g. 2026/2027.',
        ];
    }

    protected function consecutiveYears(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            [$start, $end] = array_map('intval', explode('/', (string) $value) + [0, 0]);

            if ($end !== $start + 1) {
                $fail('Academic year must span two consecutive years, e.g. 2026/2027.');
            }
        };
    }
}
