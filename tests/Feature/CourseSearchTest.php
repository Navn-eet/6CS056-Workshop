<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns JSON for the authenticated user\'s own courses', function () {
    $user = signIn();
    $other = User::factory()->create();

    Course::factory()->create(['user_id' => $user->id, 'name' => 'My Laravel Course']);
    Course::factory()->create(['user_id' => $user->id, 'name' => 'My PHP Course']);
    Course::factory()->create(['user_id' => $other->id, 'name' => 'Other Course']);

    $response = $this->getJson('/courses/search');

    $response->assertOk();
    $response->assertJsonCount(2);
    $response->assertJsonFragment(['name' => 'My Laravel Course']);
    $response->assertJsonFragment(['name' => 'My PHP Course']);

    $names = array_column($response->json(), 'name');
    expect($names)->toContain('My Laravel Course')
        ->toContain('My PHP Course')
        ->not->toContain('Other Course');
});

it('filters courses by name substring and returns empty array for no match', function () {
    $user = signIn();

    Course::factory()->create(['user_id' => $user->id, 'name' => 'Advanced Laravel']);
    Course::factory()->create(['user_id' => $user->id, 'name' => 'Intro to PHP']);

    $match = $this->getJson('/courses/search?search=Laravel');
    $match->assertOk()->assertJsonCount(1);
    expect($match->json('0.name'))->toBe('Advanced Laravel');

    $miss = $this->getJson('/courses/search?search=Python');
    $miss->assertOk()->assertExactJson([]);
});

it('does not let a normal user see another user\'s course through search', function () {
    $me = User::factory()->create(['role' => 'user']);
    $other = User::factory()->create(['role' => 'user']);

    Course::factory()->create(['user_id' => $me->id, 'name' => 'My Course']);
    Course::factory()->create(['user_id' => $other->id, 'name' => 'Secret Other Course']);

    $this->actingAs($me);

    $response = $this->getJson('/courses/search?search=Secret');

    $response->assertOk()->assertExactJson([]);

    $names = array_column($this->getJson('/courses/search')->json(), 'name');
    expect($names)->toContain('My Course')
        ->not->toContain('Secret Other Course');
});

it('returns every user\'s courses for an admin search', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $userA = User::factory()->create(['role' => 'user']);
    $userB = User::factory()->create(['role' => 'user']);

    Course::factory()->create(['user_id' => $userA->id, 'name' => 'User A Course']);
    Course::factory()->create(['user_id' => $userB->id, 'name' => 'User B Course']);

    $this->actingAs($admin);

    $response = $this->getJson('/courses/search');

    $response->assertOk();
    $names = array_column($response->json(), 'name');
    expect($names)->toContain('User A Course')
        ->toContain('User B Course');
});

it('redirects a guest from course search to login', function () {
    $this->get('/courses/search')->assertRedirect('/login');
});
