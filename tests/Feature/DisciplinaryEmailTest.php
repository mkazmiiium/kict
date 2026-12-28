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

it('emails the notice to the entered address with photos attached and a Br./Sr. greeting', function () {
    $student = ($this->makeStudent)(['email' => 'on-file@example.com']);

    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student, [
        'email' => 'other@example.com',
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ]))->assertSessionHas('status')->assertSessionMissing('warning');

    $record = DisciplinaryRecord::first();
    expect($record->email)->toBe('other@example.com')
        ->and($record->notified_at)->not->toBeNull();

    Mail::assertSent(DisciplinaryNoticeMail::class, function (DisciplinaryNoticeMail $mail) {
        $html = $mail->render();

        return $mail->hasTo('other@example.com')
            && count($mail->attachments()) === 2
            && str_contains($html, 'Dear Sr.,')
            && preg_match('/Photos related to this matter\s+are attached/', $html) === 1
            && ! str_contains($html, 'OSEM');
    });
});

it('warns and sends nothing when no email address is given', function () {
    $student = ($this->makeStudent)(['email' => null]);

    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student))
        ->assertSessionHas('warning', fn ($w) => str_contains($w, 'NOT been notified'));

    Mail::assertNothingSent();
    expect(DisciplinaryRecord::first()->notified_at)->toBeNull();
});

it('sends the pending notice once an email is added on edit', function () {
    $student = ($this->makeStudent)(['email' => null, 'gender' => 'male']);
    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student));
    $record = DisciplinaryRecord::first();

    $this->put(route('ddsdce.disciplinary.update', $record), disciplinaryPayload($student, ['email' => 'late@example.com']))
        ->assertSessionMissing('warning');

    Mail::assertSent(DisciplinaryNoticeMail::class, fn ($mail) => $mail->hasTo('late@example.com')
        && str_contains($mail->render(), 'Dear Br.,'));
    expect($record->fresh()->notified_at)->not->toBeNull();
});

it('resends the notice on request', function () {
    $student = ($this->makeStudent)(['email' => 'a@example.com']);
    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student));

    $this->post(route('ddsdce.disciplinary.resend-notice', DisciplinaryRecord::first()))
        ->assertSessionHas('status', fn ($s) => str_contains($s, 'a@example.com'));

    Mail::assertSent(DisciplinaryNoticeMail::class, 2);
});

it('sends the closure email on cancel and no longer offers escalation', function () {
    $student = ($this->makeStudent)(['email' => 'a@example.com']);
    $this->post(route('ddsdce.disciplinary.store'), disciplinaryPayload($student));
    $record = DisciplinaryRecord::first();

    $this->get(route('ddsdce.disciplinary.show', $record))->assertOk()->assertDontSee('OSEM');

    $this->post(route('ddsdce.disciplinary.cancel', $record))->assertSessionMissing('warning');
    Mail::assertSent(DisciplinaryCancelledMail::class, fn ($mail) => $mail->hasTo('a@example.com')
        && str_contains($mail->render(), 'Dear Sr.,'));

    expect(Route::has('ddsdce.disciplinary.escalate'))->toBeFalse();
});
