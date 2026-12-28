<?php

use App\Models\AcademicSession;
use App\Models\Department;
use App\Models\DisciplinaryRecord;
use App\Models\Kulliyyah;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Once;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

beforeEach(function () {
    Role::firstOrCreate(['name' => 'DDSDCE Office']);
    $this->user = User::factory()->create();
    $this->user->assignRole('DDSDCE Office');
    $this->actingAs($this->user);

    $kulliyyah = Kulliyyah::create(['name_en' => 'KICT', 'name_bm' => 'KICT']);
    $department = Department::create(['kulliyyah_id' => $kulliyyah->id, 'name_en' => 'CS', 'name_bm' => 'SK']);
    $program = Program::create(['department_id' => $department->id, 'name_en' => 'BIT', 'name_bm' => 'BIT', 'code' => 'BIT']);
    $this->student = Student::create(['name' => 'A', 'matric_no' => '1', 'program_id' => $program->id, 'department_id' => $department->id]);
});

function disciplinary(array $attrs): DisciplinaryRecord
{
    return DisciplinaryRecord::create([
        'student_id' => test()->student->id,
        'date' => today(),
        'location' => 'KICT',
        'status' => 'pending',
        'due_date' => today()->subDays(3),
        ...$attrs,
    ]);
}

it('counts overdue cases only once the notice was sent, and lists unsent emails', function () {
    disciplinary(['notified_at' => null]);                                  // past due, never sent
    disciplinary(['notified_at' => now()->subDays(20)]);                   // genuinely overdue
    disciplinary(['status' => 'cancelled', 'closure_notified_at' => null]); // closure not sent

    $response = $this->get(route('ddsdce.dashboard'))->assertOk();

    expect($response->viewData('disciplinaryOverdueCount'))->toBe(1)
        ->and($response->viewData('disciplinaryNoticeNotSentCount'))->toBe(1)
        ->and($response->viewData('disciplinaryClosureNotSentCount'))->toBe(1);

    $response->assertSee('Disciplinary Notices Not Sent')
        ->assertSee('Case-Closed Emails Not Sent')
        ->assertSee('Proposals Pending Review');
});

it('warns when the next semester has no start date', function () {
    Carbon::setTestNow('2026-11-17');

    $this->get(route('ddsdce.dashboard'))->assertSee('No semester start dates have been entered yet.');

    AcademicSession::create(['semester' => 1, 'academic_year' => '2026/2027', 'start_date' => '2026-09-28']);
    Once::flush(); // currentRegular() is memoised per request
    $this->get(route('ddsdce.dashboard'))->assertSee('No start date set for Semester 2, 2026/2027.');

    AcademicSession::create(['semester' => 2, 'academic_year' => '2026/2027', 'start_date' => '2027-03-01']);
    Once::flush();
    expect($this->get(route('ddsdce.dashboard'))->viewData('academicCalendarWarning'))->toBeNull();
});

it('shows a proposal letters card broken down by type', function () {
    $this->get(route('ddsdce.dashboard'))
        ->assertSeeInOrder(['Proposal Letters', 'Sponsorship Letter', 'Invitation Letter', 'Appointment Letter', 'Approval Letter']);
});

it('re-counts the attendance card by its own month and year', function () {
    Schema::disableForeignKeyConstraints();
    foreach (['2026-03-10', '2026-03-20', '2026-04-05', '2025-03-01'] as $i => $date) {
        DB::table('attendance_letters')->insert([
            'reference_no' => "REF/{$i}", 'letter_type_id' => 1, 'signatory_id' => 1,
            'student_id' => $this->student->id, 'date' => $date, 'body_text' => 'x',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    Schema::enableForeignKeyConstraints();

    $count = fn (array $q) => $this->getJson(route('ddsdce.dashboard.card-count', ['card' => 'attendance', ...$q]))->assertOk()->json();

    expect($count([]))->toMatchArray(['total' => 4, 'BIT' => 4, 'BCS' => 0])
        ->and($count(['year' => 2026])['total'])->toBe(3)
        ->and($count(['month' => 3])['total'])->toBe(3)
        ->and($count(['month' => 3, 'year' => 2026])['total'])->toBe(2);

    $this->getJson(route('ddsdce.dashboard.card-count', ['card' => 'nope']))->assertStatus(422);

    $this->get(route('ddsdce.dashboard'))->assertSee('data-card-filter="attendance"', false);
});

it('gives every module card its own month/year filter', function () {
    $cards = ['attendance', 'expected-graduation', 'completion', 'loa', 'readmission', 'disciplinary',
        'dsu', 'provisional', 'reinstate', 'counselling', 'proposals', 'proposal-letters'];

    $page = $this->get(route('ddsdce.dashboard'))->assertOk();
    foreach ($cards as $card) {
        $page->assertSee("data-card-filter=\"{$card}\"", false);
        $this->getJson(route('ddsdce.dashboard.card-count', ['card' => $card, 'month' => 3, 'year' => 2026]))
            ->assertOk()->assertJsonStructure(['total']);
    }

    $this->getJson(route('ddsdce.dashboard.card-count', ['card' => 'proposals']))
        ->assertJsonStructure(['total', 'pending', 'letters']);
    $this->getJson(route('ddsdce.dashboard.card-count', ['card' => 'proposal-letters']))
        ->assertJsonStructure(['total', 'type-sponsorship', 'type-invitation', 'type-appointment', 'type-approval']);
});
