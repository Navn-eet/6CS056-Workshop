<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Grace Hopper',
        'email' => 'grace.hopper@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ], $overrides);
}

/**
 * The <nav class="navbar"> element and nothing else.
 *
 * The navbar assertions have to look at this slice, never the whole body: the
 * home page links to both registers in its own content, so a body-wide
 * assertDontSee('href="'.route('students.index').'"') would fail on a correct
 * navbar, and a body-wide assertSee('Login') would pass on a page whose own
 * heading is "Login" even with the navbar reverted.
 */
function navbarMarkup(string $html): string
{
    $start = strpos($html, '<nav class="navbar">');

    if ($start === false) {
        return '';
    }

    $end = strpos($html, '</nav>', $start);

    return $end === false ? '' : substr($html, $start, $end - $start + 6);
}

/*
|--------------------------------------------------------------------------
| Route protection — REQ-040 … REQ-047, TC-06
|--------------------------------------------------------------------------
*/

it('redirects a guest to login from every protected resource route and logout', function (string $method, string $uri) {
    // Every one of the 14 resource routes plus POST /logout. A single route left
    // outside the auth group would answer 200/404 here instead of the 302.
    $response = $this->call($method, $uri);

    $response->assertStatus(302);

    expect($response->headers->get('Location'))->toEndWith('/login');
})->with([
    'students index' => ['GET', '/students'],
    'students create' => ['GET', '/students/create'],
    'students store' => ['POST', '/students'],
    'students show' => ['GET', '/students/999999'],
    'students edit' => ['GET', '/students/999999/edit'],
    'students update' => ['PUT', '/students/999999'],
    'students destroy' => ['DELETE', '/students/999999'],
    'courses index' => ['GET', '/courses'],
    'courses create' => ['GET', '/courses/create'],
    'courses store' => ['POST', '/courses'],
    'courses show' => ['GET', '/courses/999999'],
    'courses edit' => ['GET', '/courses/999999/edit'],
    'courses update' => ['PUT', '/courses/999999'],
    'courses destroy' => ['DELETE', '/courses/999999'],
    'logout' => ['POST', '/logout'],
]);

it('serves the public pages to a guest', function () {
    $home = $this->get('/');
    $login = $this->get('/login');
    $register = $this->get('/register');

    expect($home->status())->toBe(200)
        ->and($login->status())->toBe(200)
        ->and($register->status())->toBe(200);

    $login->assertSee('Login');
    $register->assertSee('Register');
});

it('redirects an authenticated user away from the login page', function () {
    signIn();

    // The `guest` middleware. Without it the login form renders to a user who is
    // already signed in — a 200, not a 500 and not the 302 asserted here.
    $response = $this->get('/login');

    $response->assertRedirect('/');

    expect($response->status())->toBe(302);
});

it('does not expose logout over GET', function () {
    signIn();

    $response = $this->get('/logout');

    expect($response->status())->toBeIn([404, 405]);

    // A route that answered GET would have logged the user out as a side effect
    // of a link prefetch or a crawler following it.
    $this->assertAuthenticated();
});

it('authenticates a guest before resolving a missing route binding', function () {
    // The ids do not exist. If `auth` ran after SubstituteBindings these would be
    // 404s; the requirement is that the guest is sent to login first.
    $courses = $this->get('/courses/999999');
    $students = $this->get('/students/999999');

    $courses->assertStatus(302);
    $students->assertStatus(302);

    expect($courses->headers->get('Location'))->toEndWith('/login')
        ->and($students->headers->get('Location'))->toEndWith('/login');
});

/*
|--------------------------------------------------------------------------
| Registration — TC-01 … TC-03, REQ-021 … REQ-026, REQ-063
|--------------------------------------------------------------------------
*/

it('registers a valid user and authenticates them', function () {
    $response = $this->post('/register', registrationPayload());

    $response->assertRedirect('/');
    $response->assertSessionHasNoErrors();

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'name' => 'Grace Hopper',
        'email' => 'grace.hopper@example.com',
    ]);

    expect(User::count())->toBe(1);
});

it('rejects a duplicate email on registration', function () {
    User::factory()->create(['email' => 'grace.hopper@example.com']);

    $response = $this->from('/register')->post('/register', registrationPayload());

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    expect(User::count())->toBe(1);
});

it('rejects a malformed email on registration', function () {
    $response = $this->from('/register')->post('/register', registrationPayload([
        'email' => 'not-an-email',
    ]));

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);

    expect(User::count())->toBe(0);
});

it('rejects a registration with every required field missing', function () {
    $response = $this->from('/register')->post('/register', []);

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors(['name', 'email', 'password']);

    expect(User::count())->toBe(0);
});

it('rejects a registration whose password confirmation does not match', function () {
    $response = $this->from('/register')->post('/register', registrationPayload([
        'password_confirmation' => 'something-else-entirely',
    ]));

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);

    expect(User::count())->toBe(0);
});

it('gives a newly registered user the user role', function () {
    $this->post('/register', registrationPayload())->assertRedirect('/');

    // Read the column, never the in-memory model: `role` is guarded, so a fresh
    // User created through create() has no role attribute at all.
    $role = DB::table('users')
        ->where('email', 'grace.hopper@example.com')
        ->value('role');

    expect($role)->toBe('user');
});

it('ignores a posted admin role on registration', function () {
    // The privilege-escalation case: the role is the application's decision,
    // never a value carried in by the request body.
    $this->post('/register', registrationPayload(['role' => 'admin']))->assertRedirect('/');

    $role = DB::table('users')
        ->where('email', 'grace.hopper@example.com')
        ->value('role');

    expect($role)->toBe('user');

    $this->assertDatabaseMissing('users', [
        'email' => 'grace.hopper@example.com',
        'role' => 'admin',
    ]);
});

it('renders the registration form with its fields, token and novalidate', function () {
    $content = $this->get('/register')->assertOk()->getContent();

    expect($content)
        ->toContain('action="'.route('register').'"')
        ->toContain('name="name"')
        ->toContain('name="email"')
        ->toContain('name="password"')
        ->toContain('name="password_confirmation"')
        ->toContain('name="_token"')
        ->toContain('novalidate');
});

/*
|--------------------------------------------------------------------------
| Login — TC-04, TC-05, TC-08, REQ-027 … REQ-032
|--------------------------------------------------------------------------
*/

it('authenticates a user with valid credentials', function () {
    $user = User::factory()->create(['email' => 'grace.hopper@example.com']);

    $response = $this->post('/login', [
        'email' => 'grace.hopper@example.com',
        'password' => 'password',
    ]);

    $response->assertRedirect('/');
    $response->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);

    expect(auth()->id())->toBe($user->id);
});

it('rejects a wrong password and an unknown email with an identical message', function () {
    User::factory()->create(['email' => 'grace.hopper@example.com']);

    $this->from('/login')->post('/login', [
        'email' => 'grace.hopper@example.com',
        'password' => 'wrong-password',
    ])->assertRedirect('/login')->assertSessionHasErrors('email');

    $wrongPassword = session('errors')->first('email');

    $this->from('/login')->post('/login', [
        'email' => 'nobody@example.com',
        'password' => 'password',
    ])->assertRedirect('/login')->assertSessionHasErrors('email');

    $unknownEmail = session('errors')->first('email');

    // No enumeration: the two branches must be indistinguishable to the client.
    expect($wrongPassword)->toBe('These credentials do not match our records.')
        ->and($unknownEmail)->toBe($wrongPassword);

    $this->assertGuest();
});

it('regenerates the session id on login', function () {
    $user = User::factory()->create(['email' => 'grace.hopper@example.com']);

    $this->get('/login')->assertOk();
    $before = session()->getId();

    $this->post('/login', [
        'email' => 'grace.hopper@example.com',
        'password' => 'password',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
    $after = session()->getId();

    expect($before)->not->toBeEmpty()
        ->and($after)->not->toBe($before);
});

/*
|--------------------------------------------------------------------------
| Logout — TC-07, REQ-033 … REQ-036
|--------------------------------------------------------------------------
*/

it('logs the user out and makes protected pages inaccessible', function () {
    signIn();

    $this->post('/logout')->assertRedirect('/');

    $this->assertGuest();

    $response = $this->get('/courses');

    $response->assertStatus(302);

    expect($response->headers->get('Location'))->toEndWith('/login');
});

it('regenerates the session token on logout', function () {
    signIn();

    // Establish a session and its token before logging out.
    $this->get('/courses')->assertOk();
    $before = session()->token();

    $this->post('/logout')->assertRedirect('/');

    $after = session()->token();

    expect($before)->not->toBeEmpty()
        ->and($after)->not->toBeEmpty()
        ->and($after)->not->toBe($before);
});

/*
|--------------------------------------------------------------------------
| Password security — TC-09, REQ-024
|--------------------------------------------------------------------------
*/

it('stores the registration password hashed, never as plain text', function () {
    $plain = 'super-secret-123';

    $this->post('/register', registrationPayload([
        'password' => $plain,
        'password_confirmation' => $plain,
    ]))->assertRedirect('/');

    // The raw column, not the model attribute: the cast would hash a plaintext
    // attribute on read and hide a controller that stored plaintext.
    $stored = DB::table('users')
        ->where('email', 'grace.hopper@example.com')
        ->value('password');

    expect($stored)->not->toBeNull()
        ->and($stored)->not->toBe($plain);

    expect(Hash::check($plain, $stored))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Navbar — REQ-050 … REQ-053
|--------------------------------------------------------------------------
|
| Both tests assert the rendered navbar slice, not the page body: the home page
| mentions Students and Courses in its own content, so asserting the body would
| pass whether or not the navbar was rendered for the right audience.
|
*/

it('shows only login and register in the navbar to a guest', function () {
    $response = $this->get('/');

    $response->assertOk();

    $navbar = navbarMarkup($response->getContent());

    // Guard first: if the slice is empty every assertion below is vacuous, and
    // "the navbar is gone" would read as a pass.
    expect($navbar)->toContain('class="brand"');

    expect($navbar)
        ->toContain('href="'.route('login').'"')
        ->toContain('href="'.route('register').'"')
        ->not->toContain('href="'.route('students.index').'"')
        ->not->toContain('href="'.route('courses.index').'"')
        ->not->toContain('action="'.route('logout').'"');
});

it('shows courses, students and a post logout form in the navbar to a user', function () {
    signIn();

    $response = $this->get('/');

    $response->assertOk();

    $navbar = navbarMarkup($response->getContent());

    expect($navbar)->toContain('class="brand"');

    expect($navbar)
        ->toContain('href="'.route('students.index').'"')
        ->toContain('href="'.route('courses.index').'"')
        // A form posting to /logout, not a link: a GET logout would be
        // triggered by a prefetch or a crawler.
        ->toContain('<form action="'.route('logout').'" method="POST"')
        ->not->toContain('href="'.route('logout').'"')
        ->not->toContain('href="'.route('login').'"')
        ->not->toContain('href="'.route('register').'"');
});
