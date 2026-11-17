<?php

use App\Models\AcademicSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'DDSDCE Office']);
    $this->user = User::factory()->create();
    $this->user->assignRole('DDSDCE Office');
    $this->actingAs($this->user);
});

it('lists sessions and flags missing start dates', function () {
    AcademicSession::create(['semester' => 1, 'academic_year' => '2026/2027']);

    $this->get(route('administration.academic-sessions.index'))
        ->assertOk()
        ->assertSee('2026/2027')
        ->assertSee('Not set');
});

it('updates a session start date', function () {
    $session = AcademicSession::create(['semester' => 1, 'academic_year' => '2026/2027']);

    $this->put(route('administration.academic-sessions.update', $session), [
        'semester' => 1,
        'academic_year' => '2026/2027',
        'start_date' => '2026-09-28',
        'is_active' => 1,
    ])->assertRedirect(route('administration.academic-sessions.index'));

    expect($session->fresh()->start_date->toDateString())->toBe('2026-09-28');
});

it('rejects duplicate sessions and non-consecutive years', function () {
    AcademicSession::create(['semester' => 2, 'academic_year' => '2026/2027']);

    $this->post(route('administration.academic-sessions.store'), [
        'semester' => 2,
        'academic_year' => '2026/2027',
    ])->assertSessionHasErrors('semester');

    $this->post(route('administration.academic-sessions.store'), [
        'semester' => 1,
        'academic_year' => '2027/2029',
    ])->assertSessionHasErrors('academic_year');
});

it('exposes start dates to the LOA form', function () {
    AcademicSession::create(['semester' => 1, 'academic_year' => '2026/2027', 'start_date' => '2026-09-28']);

    $this->get(route('ddsdce.loa.create'))
        ->assertOk()
        ->assertSee('"1|2026\/2027":"2026-09-28"', false);
});
