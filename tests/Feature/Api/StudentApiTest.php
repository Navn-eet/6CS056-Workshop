<?php

use App\Models\Student;
use Database\Seeders\StudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function studentApiPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ada Lovelace',
        'email' => 'ada.lovelace@example.com',
        'phone' => '07000000001',
        'address' => '12 Analytical Way',
        'date_of_birth' => '1990-12-10',
    ], $overrides);
}

it('lists every student with the contracted keys', function () {
    $this->seed(StudentSeeder::class);

    $response = $this->getJson('/api/students');

    $response->assertOk()->assertJsonCount(6, 'data');

    $data = $response->json('data');

    // The exact key set: an extra or missing key is a contract break even when
    // the six rows are still present.
    expect($data)->toHaveCount(6)
        ->and(array_keys($data[0]))->toBe([
            'id', 'name', 'email', 'phone', 'address', 'date_of_birth', 'age',
        ])
        ->and(array_column($data, 'email'))->toContain('nimal.perera@example.com');
});

it('renders a seeded student date as Y-m-d and the age as an integer', function () {
    $this->seed(StudentSeeder::class);

    $data = $this->getJson('/api/students')->assertOk()->json('data');

    $nimal = collect($data)->firstWhere('email', 'nimal.perera@example.com');

    expect($nimal)->not->toBeNull()
        ->and($nimal['date_of_birth'])->toBe('2001-04-18')
        ->and($nimal['age'])->toBe(Carbon::parse('2001-04-18')->age);
});

it('returns an empty data array when the register is empty', function () {
    $response = $this->getJson('/api/students');

    $response->assertOk()->assertExactJson(['data' => []]);

    expect($response->json('data'))->toBe([]);
});

it('shows a single student', function () {
    // The requested record is the second row, so a controller returning the
    // first student instead of the bound one shows Alan and fails.
    Student::factory()->create(['name' => 'Alan Turing', 'email' => 'alan@example.com']);
    $student = Student::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);

    $response = $this->getJson("/api/students/{$student->id}");

    $response->assertOk()
        ->assertJsonPath('data.id', $student->id)
        ->assertJsonPath('data.name', 'Ada Lovelace')
        ->assertJsonPath('data.email', 'ada@example.com');

    expect($response->json('data.name'))->toBe('Ada Lovelace')
        ->and($response->json('data.email'))->toBe('ada@example.com');
});

it('returns 404 for an unknown student', function () {
    $response = $this->getJson('/api/students/999999');

    // No row carries this id, so only the lookup can produce the 404.
    expect($response->status())->toBe(404);
});

it('returns 404 for a student id with a non-numeric suffix', function () {
    $student = Student::factory()->create();

    // The row exists, so the 404 comes from the route pattern rather than a
    // missing record.
    expect($this->getJson("/api/students/{$student->id}")->status())->toBe(200)
        ->and($this->getJson("/api/students/{$student->id}abc")->status())->toBe(404);
});

it('stores a valid student and returns 201 with the created resource', function () {
    $response = $this->postJson('/api/students', studentApiPayload());

    $response->assertCreated()
        ->assertJsonPath('data.name', 'Ada Lovelace')
        ->assertJsonPath('data.email', 'ada.lovelace@example.com')
        ->assertJsonPath('data.date_of_birth', '1990-12-10');

    $this->assertDatabaseHas('students', [
        'id' => $response->json('data.id'),
        'name' => 'Ada Lovelace',
        'email' => 'ada.lovelace@example.com',
        'phone' => '07000000001',
        'address' => '12 Analytical Way',
        'date_of_birth' => '1990-12-10',
    ]);

    expect(Student::count())->toBe(1);
});

it('rejects an empty body with 422 naming the required fields', function () {
    $response = $this->postJson('/api/students', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'phone'])
        ->assertJsonMissingValidationErrors(['address', 'date_of_birth']);

    expect($response->json('errors'))->toHaveKeys(['name', 'email', 'phone'])
        ->and(Student::count())->toBe(0);
});

it('rejects a duplicate email on store', function () {
    Student::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/students', studentApiPayload([
        'email' => 'taken@example.com',
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('email');

    expect(Student::count())->toBe(1);
});

it('rejects a future date of birth on store', function () {
    // Computed rather than hard-coded: a fixed future date stops being in the
    // future the day it arrives and the test would pass for the wrong reason.
    $response = $this->postJson('/api/students', studentApiPayload([
        'date_of_birth' => Carbon::tomorrow()->toDateString(),
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('date_of_birth');

    expect(Student::count())->toBe(0);
});

it('updates a student and reflects the change in the response and the database', function () {
    $student = Student::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'phone' => '07000000001',
    ]);

    $response = $this->putJson("/api/students/{$student->id}", studentApiPayload([
        'name' => 'Ada Byron',
        'email' => 'ada@example.com',
        'phone' => '07999999999',
    ]));

    $response->assertOk()
        ->assertJsonPath('data.id', $student->id)
        ->assertJsonPath('data.name', 'Ada Byron')
        ->assertJsonPath('data.phone', '07999999999');

    $this->assertDatabaseHas('students', [
        'id' => $student->id,
        'name' => 'Ada Byron',
        'phone' => '07999999999',
    ]);

    expect($student->fresh()->name)->toBe('Ada Byron')
        ->and($response->json('data.phone'))->toBe('07999999999');
});

it('allows a student to keep their own email on update', function () {
    $student = Student::factory()->create(['email' => 'ada@example.com']);

    $response = $this->putJson("/api/students/{$student->id}", studentApiPayload([
        'email' => 'ada@example.com',
    ]));

    // Without Rule::unique(...)->ignore() this is a 422 and assertOk fails.
    $response->assertOk()->assertJsonPath('data.email', 'ada@example.com');

    $this->assertDatabaseHas('students', ['id' => $student->id, 'email' => 'ada@example.com']);

    expect($response->json('data.email'))->toBe('ada@example.com');
});

it('accepts the update through PATCH, the other verb apiResource mounts', function () {
    $student = Student::factory()->create([
        'email' => 'ada@example.com',
        'phone' => '07000000001',
    ]);

    $response = $this->patchJson("/api/students/{$student->id}", studentApiPayload([
        'email' => 'ada@example.com',
        'phone' => '07111111111',
    ]));

    // A route restricted to PUT would 405 here while every PUT test still passed.
    $response->assertOk()->assertJsonPath('data.phone', '07111111111');

    expect($student->fresh()->phone)->toBe('07111111111');
});

it('rejects an update with a blank name', function () {
    $student = Student::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ]);

    $response = $this->putJson("/api/students/{$student->id}", studentApiPayload([
        'name' => '',
        'email' => 'ada@example.com',
    ]));

    $response->assertStatus(422)->assertJsonValidationErrors('name');

    expect($student->fresh()->name)->toBe('Ada Lovelace');
});

it('deletes a student and returns 204 with no body', function () {
    $student = Student::factory()->create();

    $response = $this->deleteJson("/api/students/{$student->id}");

    $response->assertNoContent();

    $this->assertDatabaseMissing('students', ['id' => $student->id]);

    expect(Student::count())->toBe(0);
});

it('returns 404 when deleting an unknown student', function () {
    $response = $this->deleteJson('/api/students/999999');

    // The table was never populated, so only the lookup can produce the 404.
    expect($response->status())->toBe(404);
});
