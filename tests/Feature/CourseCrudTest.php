<?php

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function coursePayload(array $overrides = []): array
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

it('lists every course on the index page with a formatted fee', function () {
    $user = signIn();

    Course::factory()->create([
        'user_id' => $user->id,
        'name' => 'Advanced Laravel',
        'fee' => 25000,
        'difficulty' => 'Hard',
    ]);
    Course::factory()->create([
        'user_id' => $user->id,
        'name' => 'Intro to PHP',
        'fee' => 1234.5,
        'difficulty' => 'Easy',
    ]);

    $response = $this->get('/courses');

    $response->assertOk()->assertSee('Advanced Laravel')->assertSee('Intro to PHP');

    expect($response->getContent())
        ->toContain('25,000.00')
        ->toContain('1,234.50')
        ->toContain('Hard');
});

it('renders the create form', function () {
    signIn();

    $response = $this->get('/courses/create');

    $response->assertOk()->assertSee('Create Course');

    expect($response->getContent())->toContain('action="'.route('courses.store').'"');
});

it('stores a valid course with every typed column persisted', function () {
    $user = signIn();

    $response = $this->post('/courses', coursePayload());

    $response->assertRedirect('/courses');
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('courses', [
        'user_id' => $user->id,
        'name' => 'Advanced Laravel',
        'duration' => 12,
        'fee' => '25000.00',
        'difficulty' => 'Hard',
        'is_active' => 1,
    ]);

    $course = Course::query()->firstOrFail();

    expect($course->fee)->toBe('25000.00')
        ->and($course->duration)->toBe(12)
        ->and($course->is_active)->toBeTrue()
        ->and($course->difficulty)->toBe('Hard');
});

it('rejects an unknown difficulty on store', function () {
    signIn();

    $response = $this->from('/courses/create')->post('/courses', coursePayload([
        'difficulty' => 'Impossible',
    ]));

    $response->assertSessionHasErrors('difficulty');

    expect(Course::count())->toBe(0);
});

it('rejects a negative fee on store', function () {
    signIn();

    $response = $this->from('/courses/create')->post('/courses', coursePayload([
        'fee' => '-1',
    ]));

    $response->assertSessionHasErrors('fee');

    expect(Course::count())->toBe(0);
});

it('rejects a duration of zero on store', function () {
    signIn();

    $response = $this->from('/courses/create')->post('/courses', coursePayload([
        'duration' => 0,
    ]));

    $response->assertSessionHasErrors('duration');

    expect(Course::count())->toBe(0);
});

it('rejects a missing description on store', function () {
    signIn();

    $payload = coursePayload();
    unset($payload['description']);

    $response = $this->from('/courses/create')->post('/courses', $payload);

    $response->assertSessionHasErrors('description');

    expect(Course::count())->toBe(0);
});

it('stores a posted is_active of 0 as false', function () {
    signIn();

    $this->post('/courses', coursePayload(['is_active' => '0']))
        ->assertRedirect('/courses');

    $course = Course::query()->firstOrFail();

    expect($course->is_active)->toBeFalse();

    $this->assertDatabaseHas('courses', ['id' => $course->id, 'is_active' => 0]);
});

it('renders the hidden is_active 0 before the checkbox so an unchecked box submits', function () {
    signIn();

    $content = $this->get('/courses/create')->assertOk()->getContent();

    $hiddenAt = strpos($content, '<input type="hidden" name="is_active" value="0">');
    $checkboxAt = strpos($content, '<input type="checkbox" id="is_active" name="is_active" value="1"');

    expect($hiddenAt)->not->toBeFalse()
        ->and($checkboxAt)->not->toBeFalse();

    // A browser submits same-named fields in document order and PHP keeps the last
    // one, so the hidden 0 must precede the checkbox. Reversed, an unchecked box
    // submits 1 and every course is silently saved active.
    expect($hiddenAt)->toBeLessThan($checkboxAt);
});

it('shows a single course', function () {
    // The requested record is the second row: a detail page that rendered the
    // first course instead of the bound one would show Intro and fail here.
    $user = signIn();

    Course::factory()->create([
        'user_id' => $user->id,
        'name' => 'Intro to PHP',
        'description' => 'A gentle introduction.',
    ]);
    $course = Course::factory()->create([
        'user_id' => $user->id,
        'name' => 'Advanced Laravel',
        'description' => 'Deep dive into the framework internals.',
    ]);

    $response = $this->get("/courses/{$course->id}");

    $response->assertOk();

    expect($response->getContent())
        ->toContain('Advanced Laravel')
        ->toContain('Deep dive into the framework internals.');

    expect($response->getContent())
        ->not->toContain('Intro to PHP')
        ->not->toContain('A gentle introduction.');
});

it('returns 404 for an unknown course', function () {
    signIn();

    $response = $this->get('/courses/999999');

    $response->assertNotFound();

    expect(Course::find(999999))->toBeNull();
});

it('prefills the edit form with the course data', function () {
    $user = signIn();

    $course = Course::factory()->create([
        'user_id' => $user->id,
        'name' => 'Advanced Laravel',
        'duration' => 12,
        'fee' => 25000,
    ]);

    $response = $this->get("/courses/{$course->id}/edit");

    $response->assertOk();

    expect($response->getContent())
        ->toContain('value="Advanced Laravel"')
        ->toContain('value="12"')
        ->toContain('value="25000.00"');
});

it('updates every course field', function () {
    $user = signIn();

    $course = Course::factory()->create([
        'user_id' => $user->id,
        'name' => 'Intro to PHP',
        'duration' => 8,
        'fee' => 10000,
        'difficulty' => 'Easy',
        'is_active' => true,
    ]);

    $response = $this->put("/courses/{$course->id}", coursePayload([
        'name' => 'Advanced Laravel',
        'description' => 'Deep dive into the framework internals.',
        'duration' => 16,
        'fee' => '31000.50',
        'difficulty' => 'Medium',
        'is_active' => '0',
    ]));

    $response->assertRedirect("/courses/{$course->id}");
    $response->assertSessionHasNoErrors();

    $course->refresh();

    expect($course->name)->toBe('Advanced Laravel')
        ->and($course->duration)->toBe(16)
        ->and($course->fee)->toBe('31000.50')
        ->and($course->difficulty)->toBe('Medium')
        ->and($course->is_active)->toBeFalse()
        ->and($course->description)->toBe('Deep dive into the framework internals.');
});

it('rejects an unknown difficulty on update', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id, 'difficulty' => 'Easy']);

    $response = $this->put("/courses/{$course->id}", coursePayload([
        'difficulty' => 'Impossible',
    ]));

    $response->assertSessionHasErrors('difficulty');

    expect($course->fresh()->difficulty)->toBe('Easy');
});

it('rejects a duration of zero on update', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id, 'duration' => 8]);

    $response = $this->put("/courses/{$course->id}", coursePayload([
        'duration' => 0,
    ]));

    $response->assertSessionHasErrors('duration');

    expect($course->fresh()->duration)->toBe(8);
});

it('rejects an update with no name', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id, 'name' => 'Intro to PHP']);

    $payload = coursePayload();
    unset($payload['name']);

    $response = $this->put("/courses/{$course->id}", $payload);

    $response->assertSessionHasErrors('name');

    expect($course->fresh()->name)->toBe('Intro to PHP');
});

it('accepts a duration of exactly 520 weeks', function () {
    signIn();

    $this->post('/courses', coursePayload(['duration' => 520]))
        ->assertRedirect('/courses');

    expect(Course::firstOrFail()->duration)->toBe(520);
});

it('accepts a duration beyond a full year', function () {
    // 521 weeks is past the old 520 rule ceiling but well inside the
    // unsignedInteger column, which is the only thing bounding duration now.
    signIn();

    $this->post('/courses', coursePayload(['duration' => 521]))
        ->assertRedirect('/courses')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('courses', ['duration' => 521]);

    expect(Course::firstOrFail()->duration)->toBe(521);
});

it('stores a duration of exactly 4294967295, the int unsigned ceiling', function () {
    // 4294967295 is the largest value an unsignedInteger column accepts. The
    // rule must let it through: capping below the column rejects a valid row.
    signIn();

    $this->post('/courses', coursePayload(['duration' => 4294967295]))
        ->assertRedirect('/courses')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('courses', ['duration' => 4294967295]);

    expect(Course::firstOrFail()->duration)->toBe(4294967295);
});

it('rejects a duration above the int unsigned ceiling on store', function () {
    signIn();

    $response = $this->from('/courses/create')->post('/courses', coursePayload([
        'duration' => 4294967296,
    ]));

    $response->assertSessionHasErrors('duration');

    expect(Course::count())->toBe(0);
});

it('accepts a fee of zero', function () {
    signIn();

    $this->post('/courses', coursePayload(['fee' => '0']))
        ->assertRedirect('/courses');

    expect(Course::firstOrFail()->fee)->toBe('0.00');
});

it('stores a fee of exactly 999999.99, the decimal(8,2) ceiling', function () {
    signIn();

    $this->post('/courses', coursePayload(['fee' => '999999.99']))
        ->assertRedirect('/courses')
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('courses', ['fee' => '999999.99']);

    expect(Course::firstOrFail()->fee)->toBe('999999.99');
});

it('rejects a fee above the decimal ceiling on store', function () {
    signIn();

    $response = $this->from('/courses/create')->post('/courses', coursePayload([
        'fee' => '1000000',
    ]));

    $response->assertSessionHasErrors('fee');

    expect(Course::count())->toBe(0);
});

it('rejects a fee above the decimal ceiling on update', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id, 'fee' => 10000]);

    $response = $this->put("/courses/{$course->id}", coursePayload([
        'fee' => '1000000',
    ]));

    $response->assertSessionHasErrors('fee');

    expect($course->fresh()->fee)->toBe('10000.00');
});

it('deletes a course', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id]);

    $this->delete("/courses/{$course->id}")
        ->assertRedirect('/courses');

    $this->assertDatabaseMissing('courses', ['id' => $course->id]);

    expect(Course::count())->toBe(0);
});

it('renders the same six course fields on the create and edit forms', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id]);

    $fields = ['name', 'description', 'duration', 'fee', 'difficulty', 'is_active'];

    foreach (['/courses/create', "/courses/{$course->id}/edit"] as $url) {
        $content = $this->get($url)->assertOk()->getContent();

        foreach ($fields as $field) {
            expect($content)->toContain('name="'.$field.'"');
        }
    }
});

it('posts the edit form through PUT to the update route', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id]);

    $content = $this->get("/courses/{$course->id}/edit")->assertOk()->getContent();

    expect($content)
        ->toContain('action="'.route('courses.update', $course).'"')
        ->toContain('<input type="hidden" name="_method" value="PUT">');
});

it('renders the delete component contract on the course list', function () {
    $user = signIn();

    $course = Course::factory()->create(['user_id' => $user->id]);

    $content = $this->get('/courses')->assertOk()->getContent();

    $start = strpos($content, '<form action="'.route('courses.destroy', $course).'" method="POST"');

    expect($start)->not->toBeFalse();

    $form = substr($content, $start, strpos($content, '</form>', $start) - $start);

    expect($form)
        ->toContain('name="_token"')
        ->toContain('<input type="hidden" name="_method" value="DELETE">');
});

it('renders course validation errors through the extended layout', function () {
    // The other course tests stop at the session bag. Only a followed redirect renders
    // the @error block inside the partial, inside @section('content'), inside the slot
    // that layouts/app hands to the component — the path only the course pages use.
    signIn();

    $response = $this->followingRedirects()
        ->from('/courses/create')
        ->post('/courses', coursePayload(['name' => '']))
        ->assertOk()
        ->assertSee('Create Course');

    expect($response->getContent())
        ->toContain('<p class="error">The name field is required.</p>');

    // Exactly one: a slot that rendered the section twice would show the error
    // twice, which is what a broken @extends/delegating-layout handoff looks like.
    expect(substr_count($response->getContent(), '<p class="error">'))->toBe(1);
});
