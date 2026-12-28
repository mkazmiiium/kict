<?php

use App\Mail\DisciplinaryCancelledMail;
use App\Mail\DisciplinaryNoticeMail;
use App\Models\Department;
use App\Models\DisciplinaryRecord;
use App\Models\Kulliyyah;
use App\Models\Offense;
use App\Models\Program;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Storage::fake('public');

    Role::firstOrCreate(['name' => 'DDSDCE Office']);
    $this->user = User::factory()->create();
    $this->user->assignRole('DDSDCE Office');
    $this->actingAs($this->user);

    $kulliyyah = Kulliyyah::create(['name_en' => 'KICT', 'name_bm' => 'KICT']);
    $department = Department::create(['kulliyyah_id' => $kulliyyah->id, 'name_en' => 'CS', 'name_bm' => 'SK']);
    $program = Program::create(['department_id' => $department->id, 'name_en' => 'BIT', 'name_bm' => 'BIT', 'code' => 'BIT']);

    $this->makeStudent = fn (array $attrs = []) => Student::create([
        'name' => 'Aisyah',
        'gender' => 'female',
        'matric_no' => uniqid(),
        'program_id' => $program->id,
        'department_id' => $department->id,
        ...$attrs,
    ]);
    $this->offense = Offense::create(['name' => 'Littering', 'is_active' => true]);
});

function disciplinaryPayload(Student $student, array $extra = []): array
{
    return [
        'student_id' => $student->id,
        'date' => '2026-12-28',
        'offense_id' => test()->offense->id,
        'location' => 'KICT',
        ...$extra,
    ];
}

it('does not email automatically and shows a copy panel with photos to download', function () {
    $student = ($this->makeStudent)(['email' => 'on-file@example.com']);

    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student, [
        'email' => 'other@example.com',
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ]))->assertSessionMissing('warning');

    Mail::assertNothingSent();
    $record = DisciplinaryRecord::first();
    expect($record->email)->toBe('other@example.com')->and($record->notified_at)->toBeNull();

    $this->get(route('ddsdce.disciplinary.show', $record))
        ->assertOk()
        ->assertSee('Email to Student — Disciplinary Notice')
        ->assertSee('value="other@example.com"', false)
        ->assertSee(DisciplinaryNoticeMail::SUBJECT)
        ->assertSee('Dear Sr.,')
        ->assertSee('by <strong>'.today()->addDays(14)->format('d M Y').'</strong>', false)
        ->assertSee('download="photo-evidence-1.jpg"', false)
        ->assertSee('download="photo-evidence-2.png"', false)
        ->assertSee('Mark as Sent')
        ->assertDontSee('OSEM');
});

it('warns when no email address is given', function () {
    $student = ($this->makeStudent)(['email' => null]);

    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student))
        ->assertSessionHas('warning', fn ($w) => str_contains($w, 'No email address'));

    $this->get(route('ddsdce.disciplinary.show', DisciplinaryRecord::first()))
        ->assertSee('No email address — edit the record to add one')
        ->assertDontSee('Send via System Email');
});

it('starts the 14 days when the notice is marked as sent', function () {
    $student = ($this->makeStudent)(['email' => 'a@example.com']);
    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student));
    $record = DisciplinaryRecord::first();
    $record->update(['due_date' => '2020-01-01']);

    $this->post(route('ddsdce.disciplinary.notice.mark-sent', $record))->assertSessionHas('status');

    $record->refresh();
    expect($record->notified_at)->not->toBeNull()
        ->and($record->due_date->toDateString())->toBe(today()->addDays(14)->toDateString());
    Mail::assertNothingSent();
});

it('can still send the notice through the system, with photos and a Br. greeting', function () {
    $student = ($this->makeStudent)(['email' => 'a@example.com', 'gender' => 'male']);
    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student, [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ]));
    $record = DisciplinaryRecord::first();

    $this->post(route('ddsdce.disciplinary.notice.send', $record))
        ->assertSessionHas('status', fn ($s) => str_contains($s, 'a@example.com'));

    Mail::assertSent(DisciplinaryNoticeMail::class, fn (DisciplinaryNoticeMail $mail) => $mail->hasTo('a@example.com')
        && count($mail->attachments()) === 1
        && str_contains($mail->render(), 'Dear Br.,')
        && str_contains($mail->render(), 'A photo related to this matter'));
    expect($record->fresh()->notified_at)->not->toBeNull();
});

it('shows the case-closed email after cancelling, without sending it', function () {
    $student = ($this->makeStudent)(['email' => 'a@example.com']);
    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student));
    $record = DisciplinaryRecord::first();

    $this->post(route('ddsdce.disciplinary.cancel', $record));
    Mail::assertNothingSent();

    $this->get(route('ddsdce.disciplinary.show', $record))
        ->assertSee('Email to Student — Case Closed')
        ->assertSee(DisciplinaryCancelledMail::SUBJECT)
        ->assertSee('Dear Sr.,')
        ->assertDontSee('Email to Student — Disciplinary Notice');

    $this->post(route('ddsdce.disciplinary.closure.mark-sent', $record));
    expect($record->fresh()->closure_notified_at)->not->toBeNull();

    expect(Route::has('ddsdce.disciplinary.escalate'))->toBeFalse();
});

it('shows notice and case-closed sent status in the list', function () {
    $student = ($this->makeStudent)(['email' => 'a@example.com']);
    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student));
    $record = DisciplinaryRecord::first();

    $this->get(route('ddsdce.disciplinary.index'))
        ->assertSeeInOrder(['Disciplinary Notice', 'Case Closed', 'Not Sent', '—']);

    $record->update(['notified_at' => now(), 'status' => 'cancelled', 'closure_notified_at' => now()]);

    $this->get(route('ddsdce.disciplinary.index'))
        ->assertSeeInOrder(['Sent', 'Sent'])
        ->assertDontSee('Not Sent');
});
