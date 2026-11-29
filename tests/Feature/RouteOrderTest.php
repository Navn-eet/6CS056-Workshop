<?php

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves the student create form at /students/create, not the parameter route', function () {
    signIn();

    Student::factory()->create(['name' => 'Ada Lovelace']);

    $response = $this->get('/students/create');

    $response->assertOk()->assertSee('Create Student');

    // The create form, not a detail page for a student named "create".
    expect($response->getContent())
        ->toContain('action="'.route('students.store').'"')
        ->not->toContain('Ada Lovelace');
});

it('serves the course create form at /courses/create, not the parameter route', function () {
    $user = signIn();

    Course::factory()->create(['user_id' => $user->id, 'name' => 'Advanced Laravel']);

    $response = $this->get('/courses/create');

    $response->assertOk()->assertSee('Create Course');

    expect($response->getContent())
        ->toContain('action="'.route('courses.store').'"')
        ->not->toContain('Advanced Laravel');
});

it('still resolves numeric ids through the parameter routes', function () {
    $user = signIn();

    $student = Student::factory()->create(['name' => 'Ada Lovelace']);
    $course = Course::factory()->create(['user_id' => $user->id, 'name' => 'Advanced Laravel']);

    $this->get("/students/{$student->id}")
        ->assertOk()
        ->assertSee('Ada Lovelace');

    $this->get("/courses/{$course->id}")
        ->assertOk()
        ->assertSee('Advanced Laravel');
});

// Deliberately a guest: the subject here is Route::pattern, which rejects the
// URI at match time, before any middleware runs. A session would change nothing,
// unlike the neighbourhood's numeric-id tests, which need auth to reach a page.
it('returns 404 for a student id with a non-numeric suffix', function () {
    $student = Student::factory()->create();

    $response = $this->get("/students/{$student->id}abc");

    $response->assertNotFound();

    // The row exists, so the 404 comes from the route pattern, not a missing record.
    expect(Student::find($student->id))->not->toBeNull();
});

it('returns 404 for a course id with a non-numeric suffix', function () {
    signIn();

    $course = Course::factory()->create();

    $response = $this->get("/courses/{$course->id}abc");

    $response->assertNotFound();

    expect(Course::find($course->id))->not->toBeNull();
});
