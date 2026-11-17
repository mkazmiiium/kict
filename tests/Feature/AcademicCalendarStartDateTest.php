<?php

use App\Models\AcademicSession;
use App\Models\DsuStudent;
use App\Models\ReadmissionCondition;
use App\Models\ReadmissionLetter;
use App\Models\Signatory;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Once;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

function makeSession(int $semester, string $year, ?string $start): AcademicSession
{
    return AcademicSession::create(['semester' => $semester, 'academic_year' => $year, 'start_date' => $start]);
}

it('derives the current regular semester from start dates, skipping semester 3', function () {
    makeSession(1, '2025/2026', '2025-10-06');
    makeSession(2, '2025/2026', '2026-03-02');
    makeSession(3, '2025/2026', '2026-07-06');
    makeSession(1, '2026/2027', '2026-09-28');

    Carbon::setTestNow('2026-08-01'); // during the short semester
    expect(AcademicSession::currentRegular()->label())->toBe('Semester 2, 2025/2026');
});

it('picks a newly started semester', function () {
    makeSession(2, '2025/2026', '2026-03-02');
    makeSession(1, '2026/2027', '2026-09-28');

    Carbon::setTestNow('2026-11-17');
    expect(AcademicSession::currentRegular()->label())->toBe('Semester 1, 2026/2027');
});

it('counts DSU semesters from the calendar, falling back to config', function () {
    $joined = makeSession(1, '2025/2026', null);
    $student = (new DsuStudent)->setRelation('joinedAcademicSession', $joined);

    // No start dates yet → config fallback.
    config(['academic.current_year' => '2025/2026', 'academic.current_semester' => 2]);
    expect($student->semestersSinceJoining())->toBe(2);

    Once::flush();
    makeSession(1, '2026/2027', '2026-09-28');
    Carbon::setTestNow('2026-11-17');
    expect($student->semestersSinceJoining())->toBe(3);
});

function renderReadmissionPdf(?string $startDate): string
{
    $letter = (new ReadmissionLetter(['reference_no' => 'REF/1', 'meeting_number' => '5']))
        ->setRelation('readmissionAcademicSession', new AcademicSession([
            'semester' => 1, 'academic_year' => '2026/2027', 'start_date' => $startDate,
        ]))
        ->setRelation('readmissionCondition', new ReadmissionCondition(['name' => 'Probation', 'footnote_text' => 'Note']))
        ->setRelation('student', new Student(['name' => 'Test Student', 'matric_no' => '123']))
        ->setRelation('signatory', new Signatory(['name' => 'Signer']));

    return view('ddsdce.readmission.pdf', [
        'readmissionLetter' => $letter,
        'formattedDate' => '17 November 2026',
    ])->render();
}

it('quotes the semester start date in the readmission letter when set', function () {
    expect(renderReadmissionPdf('2026-09-28'))->toContain('The semester will begin on <strong>28th September 2026</strong>.');
    expect(renderReadmissionPdf(null))->not->toContain('The semester will begin on');
});
