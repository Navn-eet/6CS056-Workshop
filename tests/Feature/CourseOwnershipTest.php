<?php

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function ownedCoursePayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Advanced Laravel',
        'description' => 'Deep dive into the framework internals.',
        'duration' => 12,
        'fee' => '25000.00',
        'difficulty' => 'Hard',
        'is_active' => '1',
    ], $overrides);
}

/*
|--------------------------------------------------------------------------
| Owner isolation — TC-10, REQ-086, REQ-092 … REQ-095
|--------------------------------------------------------------------------
*/

it('shows a regular user only their own courses on the index', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    Course::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Owner Only Course',
    ]);
    Course::factory()->create([
        'user_id' => $intruder->id,
        'name' => 'Intruder Course',
    ]);

    signIn($intruder);

    $response = $this->get('/courses');

    $response->assertOk();
    $response->assertSee('Intruder Course');
    $response->assertDontSee('Owner Only Course');

    expect($response->getContent())
        ->toContain('Intruder Course')
        ->not->toContain('Owner Only Course');
});

it('refuses a non-owner the show action with 403', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Owner Only Course',
    ]);

    signIn();

    $response = $this->get("/courses/{$course->id}");

    $response->assertForbidden();

    expect($response->status())->toBe(403);
});

it('refuses a non-owner the edit action with 403', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->create(['user_id' => $owner->id]);

    signIn();

    $response = $this->get("/courses/{$course->id}/edit");

    $response->assertForbidden();

    expect($response->status())->toBe(403);
});

it('refuses a non-owner an update and leaves the row unchanged', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Owner Original',
        'duration' => 8,
    ]);

    signIn();

    $response = $this->put("/courses/{$course->id}", ownedCoursePayload([
        'name' => 'Hijacked Name',
        'duration' => 99,
    ]));

    $response->assertForbidden();

    // A 403 that still wrote would pass a status-only assertion.
    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Owner Original',
        'duration' => 8,
    ]);

    expect($course->fresh()->name)->toBe('Owner Original')
        ->and($course->fresh()->duration)->toBe(8);
});

it('refuses a non-owner a delete and leaves the row present', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->create(['user_id' => $owner->id]);

    signIn();

    $response = $this->delete("/courses/{$course->id}");

    $response->assertForbidden();

    $this->assertDatabaseHas('courses', ['id' => $course->id]);

    expect(Course::whereKey($course->id)->exists())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Administrator access — TC-11, REQ-087, REQ-015, REQ-016
|--------------------------------------------------------------------------
*/

it('shows an admin every course on the index', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    Course::factory()->create([
        'user_id' => $owner->id,
        'name' => 'First Owner Course',
    ]);
    Course::factory()->create([
        'user_id' => $other->id,
        'name' => 'Second Owner Course',
    ]);

    signIn(User::factory()->admin()->create());

    $response = $this->get('/courses');

    $response->assertOk();

    expect($response->getContent())
        ->toContain('First Owner Course')
        ->toContain('Second Owner Course');
});

it('lets an admin view and edit a course they do not own', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Admin Visible Course',
    ]);

    signIn(User::factory()->admin()->create());

    $show = $this->get("/courses/{$course->id}");
    $edit = $this->get("/courses/{$course->id}/edit");

    $show->assertOk();
    $edit->assertOk();

    expect($show->getContent())->toContain('Admin Visible Course')
        ->and($edit->getContent())->toContain('value="Admin Visible Course"');
});

it('lets an admin update and delete a course they do not own', function () {
    $owner = User::factory()->create();
    $course = Course::factory()->create([
        'user_id' => $owner->id,
        'name' => 'Admin Managed Course',
    ]);

    signIn(User::factory()->admin()->create());

    $this->put("/courses/{$course->id}", ownedCoursePayload([
        'name' => 'Admin Renamed Course',
    ]))->assertRedirect("/courses/{$course->id}");

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Admin Renamed Course',
        'user_id' => $owner->id,
    ]);

    $this->delete("/courses/{$course->id}")->assertRedirect('/courses');

    $this->assertDatabaseMissing('courses', ['id' => $course->id]);

    expect(Course::whereKey($course->id)->exists())->toBeFalse();
});

it('lets an admin manage a student they did not create', function () {
    // Students are institute-wide, so no ownership applies; the admin path must
    // still reach every action.
    $student = Student::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    signIn(User::factory()->admin()->create());

    $this->get('/students')->assertOk();
    $this->getJson('/students/data')->assertOk()->assertJsonFragment(['name' => 'Ada Lovelace']);
    $this->get("/students/{$student->id}")->assertOk()->assertSee('ada@example.com');

    $this->put("/students/{$student->id}", [
        'name' => 'Ada Byron',
        'email' => 'ada@example.com',
        'phone' => '07999999999',
        'address' => '12 Analytical Way',
        'date_of_birth' => '1990-12-10',
    ])->assertRedirect("/students/{$student->id}");

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Ada Byron',
        'phone' => '07999999999',
    ]);

    $this->delete("/students/{$student->id}")->assertRedirect('/students');

    $this->assertDatabaseMissing('students', ['id' => $student->id]);

    expect(Student::whereKey($student->id)->exists())->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| Owner assignment — TC-12, REQ-084, REQ-085, SEC-01, SEC-02
|--------------------------------------------------------------------------
*/

it('assigns a created course to the session user, not a posted user_id', function () {
    $actor = signIn();
    $other = User::factory()->create();

    $response = $this->post('/courses', ownedCoursePayload([
        'user_id' => $other->id,
    ]));

    $response->assertRedirect('/courses');
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('courses', [
        'name' => 'Advanced Laravel',
        'user_id' => $actor->id,
    ]);
    $this->assertDatabaseMissing('courses', [
        'name' => 'Advanced Laravel',
        'user_id' => $other->id,
    ]);

    expect(Course::firstOrFail()->user_id)->toBe($actor->id);
});

it('does not mass-assign user_id on the Course model', function () {
    $course = new Course(['user_id' => 1]);

    expect($course->user_id)->toBeNull();
});

it('does not mass-assign role on the User model', function () {
    $user = new User(['role' => 'admin']);

    expect($user->role)->toBeNull();
});

it('renders an empty course index for a user with no courses', function () {
    signIn();

    $response = $this->get('/courses');

    $response->assertOk();
    $response->assertSee('No courses found.');

    expect($response->status())->toBe(200)
        ->and(Course::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Students are shared — REQ-012, REQ-014
|--------------------------------------------------------------------------
*/

it('lets two different users read and update the same student', function () {
    $first = signIn();

    $student = Student::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'shared@example.com',
        'phone' => '07000000001',
    ]);

    $this->get("/students/{$student->id}")->assertOk()->assertSee('Ada Lovelace');

    $this->put("/students/{$student->id}", [
        'name' => 'Ada First Update',
        'email' => 'shared@example.com',
        'phone' => '07000000002',
        'address' => '12 Analytical Way',
        'date_of_birth' => '1990-12-10',
    ])->assertRedirect("/students/{$student->id}");

    $second = User::factory()->create();
    signIn($second);

    $this->get("/students/{$student->id}")->assertOk()->assertSee('Ada First Update');

    $this->put("/students/{$student->id}", [
        'name' => 'Ada Second Update',
        'email' => 'shared@example.com',
        'phone' => '07000000003',
        'address' => '12 Analytical Way',
        'date_of_birth' => '1990-12-10',
    ])->assertRedirect("/students/{$student->id}");

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Ada Second Update',
        'phone' => '07000000003',
    ]);

    expect($student->fresh()->name)->toBe('Ada Second Update')
        ->and($student->fresh()->phone)->toBe('07000000003')
        ->and($first->id)->not->toBe($second->id);
});
