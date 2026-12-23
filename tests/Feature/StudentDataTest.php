<?php

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns students with current_page and last_page from the data endpoint', function () {
    signIn();

    Student::factory()->create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'phone' => '07000000001',
    ]);

    $response = $this->getJson('/students/data');

    $response->assertOk()
        ->assertJsonStructure(['students', 'current_page', 'last_page'])
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 1)
        ->assertJsonCount(1, 'students');

    $row = $response->json('students.0');
    expect($row['name'])->toBe('Ada Lovelace')
        ->and($row['email'])->toBe('ada@example.com')
        ->and($row['phone'])->toBe('07000000001');
});

it('paginates students with a page size of 5', function () {
    signIn();

    foreach (range(1, 6) as $i) {
        Student::factory()->create([
            'name' => "Student {$i}",
            'email' => "student{$i}@example.com",
        ]);
    }

    $page1 = $this->getJson('/students/data?page=1');

    $page1->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(5, 'students');

    $page2 = $this->getJson('/students/data?page=2');

    $page2->assertOk()
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(1, 'students');

    $page1Ids = array_column($page1->json('students'), 'id');
    $page2Ids = array_column($page2->json('students'), 'id');
    expect(array_intersect($page1Ids, $page2Ids))->toBe([]);
});

it('clamps a page beyond the end instead of erroring', function () {
    signIn();

    foreach (range(1, 6) as $i) {
        Student::factory()->create(['email' => "clamp{$i}@example.com"]);
    }

    $response = $this->getJson('/students/data?page=999');

    $response->assertOk()
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(1, 'students');
});

it('filters students by search term and returns an empty result for a miss', function () {
    signIn();

    Student::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'phone' => '07000000001']);
    Student::factory()->create(['name' => 'Alan Turing', 'email' => 'alan@example.com', 'phone' => '07000000002']);

    $match = $this->getJson('/students/data?search=Ada');

    $match->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 1)
        ->assertJsonCount(1, 'students');
    expect($match->json('students.0.name'))->toBe('Ada Lovelace');

    $miss = $this->getJson('/students/data?search=zzzz-no-match');

    $miss->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 1)
        ->assertJsonCount(0, 'students')
        ->assertJsonPath('students', []);
});

it('redirects a guest from the students data endpoint to login', function () {
    $this->get('/students/data')->assertRedirect('/login');
});
