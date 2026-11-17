<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicSession extends Model
{
    protected $fillable = [
        'semester',
        'academic_year',
        'start_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'semester' => 'integer',
            'start_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The regular semester (1 or 2) currently running, i.e. the latest one
     * whose academic-calendar start date has already passed. Semester 3 (the
     * short semester) is skipped, so during it the preceding Semester 2 is
     * still treated as current. Null when no start dates have been entered.
     * Memoised for the request since list pages call it once per row.
     */
    public static function currentRegular(): ?self
    {
        return once(fn () => static::query()
            ->whereIn('semester', [1, 2])
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<=', today())
            ->orderByDesc('start_date')
            ->first());
    }

    public function label(): string
    {
        return "Semester {$this->semester}, {$this->academic_year}";
    }
}
