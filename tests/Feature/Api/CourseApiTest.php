<?php

use App\Models\Course;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function courseApiPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Advanced Laravel',
        'description' => 'Deep dive into the framework internals.',
        'duration' => 12,
        'fee' => '25000.00',
        'difficulty' => 'Hard',
        'is_active' => true,
    ], $overrides);
}

it('lists every course with the contracted keys', function () {
    $this->seed(DatabaseSeeder::class);

    $response = $this->getJson('/api/courses');

    $response->assertOk()->assertJsonCount(6, 'data');

    $data = $response->json('data');

    expect($data)->toHaveCount(6)
        ->and(array_keys($data[0]))->toBe([
            'id', 'name', 'description', 'duration', 'fee',
            'difficulty', 'is_active', 'created_at', 'updated_at',
        ])
        ->and(array_column($data, 'name'))->toContain('Full-Stack Web Development');
});

it('renders the seeded fee as a string and is_active as a boolean', function () {
    $this->seed(DatabaseSeeder::class);

    $data = $this->getJson('/api/courses')->assertOk()->json('data');

    $marketing = collect($data)->firstWhere('name', 'Digital Marketing');
    $fullStack = collect($data)->firstWhere('name', 'Full-Stack Web Development');

    // `decimal:2` must survive the resource: a float here would serialise as
    // 25000 and lose the scale the column carries.
    expect($marketing)->not->toBeNull()
        ->and($marketing['is_active'])->toBeFalse()
        ->and($fullStack['is_active'])->toBeTrue()
        ->and($fullStack['fee'])->toBeString()
        ->and($fullStack['fee'])->toBe('75000.00')
        ->and($marketing['fee'])->toBe('25000.00');
});

it('returns an empty data array when the catalogue is empty', function () {
    $response = $this->getJson('/api/courses');

    $response->assertOk()->assertExactJson(['data' => []]);

    expect($response->json('data'))->toBe([]);
});

it('shows a single course', function () {
    // Second row, so returning the first course instead of the bound one fails.
    Course::factory()->create(['name' => 'Intro to PHP']);
    $course = Course::factory()->create([
        'name' => 'Advanced Laravel',
        'fee' => 25000,
        'difficulty' => 'Hard',
    ]);

    $response = $this->getJson("/api/courses/{$course->id}");

    $response->assertOk()
        ->assertJsonPath('data.id', $course->id)
        ->assertJsonPath('data.name', 'Advanced Laravel')
        ->assertJsonPath('data.fee', '25000.00');

    expect($response->json('data.name'))->toBe('Advanced Laravel');
});

it('returns 404 for an unknown course', function () {
    $response = $this->getJson('/api/courses/999999');

    // No row carries this id, so only the lookup can produce the 404.
    expect($response->status())->toBe(404);
});

it('returns 404 for a course id with a non-numeric suffix', function () {
    $course = Course::factory()->create();

    // The bare id resolves, so the 404 is the route pattern rejecting the
    // suffix rather than a missing record.
    expect($this->getJson("/api/courses/{$course->id}")->status())->toBe(200)
        ->and($this->getJson("/api/courses/{$course->id}abc")->status())->toBe(404);
});

it('stores a valid course and returns 201 with the created resource', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/courses', courseApiPayload());

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Advanced Laravel')
        ->assertJsonPath('data.duration', 12)
        ->assertJsonPath('data.difficulty', 'Hard')
        ->assertJsonPath('data.is_active', true);

    $this->assertDatabaseHas('courses', [
        'id' => $response->json('data.id'),
        'name' => 'Advanced Laravel',
        'duration' => 12,
        'fee' => '25000.00',
        'difficulty' => 'Hard',
        'is_active' => 1,
        'user_id' => $user->id,
    ]);

    expect(Course::count())->toBe(1)
        ->and($response->json('data.fee'))->toBe('25000.00')
        ->and(Course::query()->firstOrFail()->user_id)->toBe($user->id);
});

it('rejects an empty body with 422 naming the required fields', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $response = $this->postJson('/api/courses', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'description', 'duration', 'fee', 'difficulty'])
        ->assertJsonMissingValidationErrors(['is_active']);

    expect($response->json('errors'))->toHaveKeys([
        'name', 'description', 'duration', 'fee', 'difficulty',
    ])->and(Course::count())->toBe(0);
});

it('rejects an unknown difficulty on store', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $response = $this->postJson('/api/courses', courseApiPayload([
        'difficulty' => 'Impossible',
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('difficulty');

    expect(Course::count())->toBe(0);
});

it('rejects a fee above the decimal(8,2) ceiling', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $response = $this->postJson('/api/courses', courseApiPayload([
        'fee' => '1000000',
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('fee');

    expect(Course::count())->toBe(0);
});

it('rejects a duration above the unsigned integer ceiling', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $response = $this->postJson('/api/courses', courseApiPayload([
        'duration' => 4294967296,
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('duration');

    expect(Course::count())->toBe(0);
});

it('accepts the fee and duration ceilings themselves', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    // The boundary the two rejection tests above must sit just outside; a
    // `max` one unit too low would fail here while both of them still passed.
    $response = $this->postJson('/api/courses', courseApiPayload([
        'fee' => '999999.99',
        'duration' => 4294967295,
    ]));

    $response->assertCreated()
        ->assertJsonPath('data.duration', 4294967295)
        ->assertJsonPath('data.fee', '999999.99');

    $this->assertDatabaseHas('courses', [
        'id' => $response->json('data.id'),
        'fee' => '999999.99',
        'duration' => 4294967295,
        'user_id' => $user->id,
    ]);

    expect($response->json('data.fee'))->toBe('999999.99');
});

it('stores is_active as false when the payload sends false', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    $response = $this->postJson('/api/courses', courseApiPayload([
        'is_active' => false,
    ]));

    $response->assertCreated()->assertJsonPath('data.is_active', false);

    // The row, not the echo: a controller that dropped the key would still let
    // the column default to true.
    $this->assertDatabaseHas('courses', [
        'id' => $response->json('data.id'),
        'is_active' => 0,
        'user_id' => $user->id,
    ]);

    expect($response->json('data.is_active'))->toBeFalse();
});

it('defaults is_active to true when the payload omits it', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');

    // `is_active` is optional, so `validated()` never carries it: the column
    // default writes 1 while the in-memory model has no attribute at all. Only
    // a re-read after the insert puts `true` in the 201 body rather than null.
    $payload = courseApiPayload();
    unset($payload['is_active']);

    $response = $this->postJson('/api/courses', $payload);

    $response->assertCreated();

    expect($response->json('data.is_active'))->toBeTrue();

    $this->assertDatabaseHas('courses', [
        'id' => $response->json('data.id'),
        'is_active' => 1,
        'user_id' => $user->id,
    ]);
});

it('updates a course and reflects the change in the response and the database', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $course = Course::factory()->create([
        'name' => 'Advanced Laravel',
        'fee' => 25000,
        'duration' => 12,
        'difficulty' => 'Hard',
        'is_active' => true,
    ]);

    $response = $this->putJson("/api/courses/{$course->id}", courseApiPayload([
        'name' => 'Advanced Laravel II',
        'fee' => '12345.60',
        'duration' => 16,
        'difficulty' => 'Medium',
        'is_active' => false,
    ]));

    $response->assertOk()
        ->assertJsonPath('data.id', $course->id)
        ->assertJsonPath('data.name', 'Advanced Laravel II')
        ->assertJsonPath('data.duration', 16)
        ->assertJsonPath('data.difficulty', 'Medium')
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('data.fee', '12345.60');

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'name' => 'Advanced Laravel II',
        'duration' => 16,
        'fee' => '12345.60',
        'difficulty' => 'Medium',
        'is_active' => 0,
    ]);

    expect($course->fresh()->name)->toBe('Advanced Laravel II')
        ->and($course->fresh()->duration)->toBe(16);
});

it('accepts the update through PATCH, the other verb apiResource mounts', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $course = Course::factory()->create([
        'fee' => 25000,
        'duration' => 12,
    ]);

    $response = $this->patchJson("/api/courses/{$course->id}", courseApiPayload([
        'duration' => 18,
    ]));

    // A route restricted to PUT would 405 here while every PUT test still passed.
    $response->assertOk()->assertJsonPath('data.duration', 18);

    expect($course->fresh()->duration)->toBe(18);
});

it('rejects an update with a blank name', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $course = Course::factory()->create(['name' => 'Advanced Laravel']);

    $response = $this->putJson("/api/courses/{$course->id}", courseApiPayload([
        'name' => '',
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('name');

    expect($course->fresh()->name)->toBe('Advanced Laravel');
});

it('rejects an unknown difficulty on update', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $course = Course::factory()->create(['difficulty' => 'Hard']);

    $response = $this->putJson("/api/courses/{$course->id}", courseApiPayload([
        'difficulty' => 'Impossible',
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('difficulty');

    expect($course->fresh()->difficulty)->toBe('Hard');
});

it('deletes a course and returns 204 with no body', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $course = Course::factory()->create();

    $response = $this->deleteJson("/api/courses/{$course->id}");

    $response->assertNoContent();

    $this->assertDatabaseMissing('courses', ['id' => $course->id]);

    expect(Course::count())->toBe(0);
});

it('returns 404 when deleting an unknown course', function () {
    $this->actingAs(User::factory()->create(), 'sanctum');

    $response = $this->deleteJson('/api/courses/999999');

    // The table was never populated, so only the lookup can produce the 404.
    expect($response->status())->toBe(404);
});

it('rejects an invalid difficulty at the database level', function () {
    $owner = User::factory()->create();

    // The API rule and the MySQL enum are separate guards; this one pins the
    // enum, so dropping the rule alone is still caught here.
    try {
        DB::table('courses')->insert([
            'user_id' => $owner->id,
            'name' => 'Broken Row',
            'description' => 'Inserted past the request rules.',
            'duration' => 1,
            'fee' => '10.00',
            'difficulty' => 'Impossible',
            'is_active' => 1,
        ]);
    } catch (Throwable $exception) {
        expect($exception->getCode())->toBe('01000')
            ->and(Course::count())->toBe(0);

        return;
    }

    $this->fail('The enum on courses.difficulty did not reject an unknown difficulty.');
});

it('rejects an unauthenticated store with 401', function () {
    $response = $this->postJson('/api/courses', courseApiPayload());

    $response->assertStatus(401);
    expect(Course::count())->toBe(0);
});

it('ignores a spoofed user_id and stores the owner from the sanctum token', function () {
    $owner = User::factory()->create();
    $victim = User::factory()->create();
    $this->actingAs($owner, 'sanctum');

    $response = $this->postJson('/api/courses', courseApiPayload([
        'user_id' => $victim->id,
    ]));

    $response->assertCreated();
    $this->assertDatabaseHas('courses', [
        'id' => $response->json('data.id'),
        'user_id' => $owner->id,
    ]);
    expect(Course::query()->findOrFail($response->json('data.id'))->user_id)->toBe($owner->id);
});
