# 6CS056 Workshop 4 — Training Institute

A Laravel admin application for a training institute, written as coursework for 6CS056 Workshop 4.
The institute keeps two registers — a student register and a course catalogue — each with list,
detail, create, edit and delete pages, on Blade, backed by MySQL.

Workshop 4 adds accounts and course ownership to the registers built in the earlier workshops. A
member of staff registers an account and signs in. Every course belongs to the account that created
it, and only that account or an administrator can see or change it. The student register has no
owner, so it is shared by the whole institute.

## Requirements

- PHP 8.3 or newer, with Composer 2; tested on PHP 8.5.4.
- MySQL 8, reachable at `127.0.0.1:3306`.
- Node.js and npm, for the Vite build that compiles the Tailwind stylesheet.

## Clone and install

```bash
git clone https://github.com/Navn-eet/6CS056-Workshop.git
cd 6CS056-Workshop
git switch workshop-06
composer install
npm install
cp .env.example .env
php artisan key:generate
```

`.env` is never committed, so every clone makes its own copy. `.env.example` supplies every key with
`DB_PASSWORD` left blank, so set that one value to your MySQL root password. The rest already read
`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=WorkshopDB` and
`DB_USERNAME=root`.

Then create both databases — `WorkshopDB` for the application and `WorkshopDB_test` for the tests,
which `phpunit.xml` points the suite at:

```sql
CREATE DATABASE WorkshopDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE WorkshopDB_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Last, build the stylesheet. `resources/css/app.css` is compiled by Vite into `public/build/`, and
neither `public/build/` nor `node_modules/` is committed, so every clone builds it once:

```bash
npm run build
```

`npm run dev` does the same in watch mode while you work on the views.

## Start it

A fresh checkout runs these in order:

```bash
composer install
npm install
npm run build
php artisan migrate --seed
php artisan serve
```

`npm run dev` replaces `npm run build` while developing. Without a build, `@vite` has no manifest to
resolve and the pages cannot load their assets.

Then open <http://127.0.0.1:8000>. The seeders leave six students, six courses and the two accounts
listed below. All six courses belong to the staff account; one of them, Digital Marketing, is
inactive.

The migration that gives each course an owner clears the course table before adding the column,
because the rows already there have no owner to record.

## Accounts

| Email | Password | Role |
|---|---|---|
| `admin@example.com` | `Admin@123` | administrator |
| `staff@example.com` | `Staff@123` | staff member |

The administrator sees and manages every course in the catalogue. A staff member sees and manages
only the courses they created. Both have full access to the shared student register. The sign-in
page links to a registration form, and an account created there starts as a staff member with no
courses.

## Access

The home page, the sign-in form and the registration form are public. Every other page, and signing
out, needs a signed-in account: a visitor who is not signed in is sent to the sign-in form, and
returned to the page they asked for once they sign in. A visitor who is already signed in and opens
the sign-in or registration form is sent back to the home page.

A course can only be seen or changed by the account that created it, or by an administrator. Anyone
else receives a 403 Forbidden response, and the course does not appear in their list at all: the
course list shows every course to an administrator and only their own to a staff member. Students
have no owner, so any signed-in account can view, edit and delete any student.

## Commands

```bash
php artisan test --compact                    # run the Pest suite
vendor/bin/pint --dirty                       # format the PHP files you changed
curl -H 'Accept: application/json' http://127.0.0.1:8000/api/students
```

## Structure

- `app/Http/Controllers/StudentController.php` and `CourseController.php` hold the seven resource
  actions — `index`, `create`, `store`, `show`, `edit`, `update`, `destroy` — plus one private
  `rules()` method each, called from both `store` and `update`. `CourseController` files each new
  course under the signed-in account, lists only the courses that account may see, and checks the
  `manage-course` gate in `show`, `edit`, `update` and `destroy`.
- `app/Http/Controllers/AuthController.php` holds sign-in, registration and sign-out.
- `app/Models/User.php` relates a user to the courses they own and answers `isAdmin()`; `Course.php`
  belongs to its owner. The `manage-course` gate that decides this is defined in
  `app/Providers/AppServiceProvider.php`.
- `routes/web.php` sets numeric patterns for `student` and `course`, then the public home route, a
  `guest` group holding sign-in and registration, and an `auth` group holding sign-out and the two
  `Route::resource` registrations.
- Views: `auth/login.blade.php` and `auth/register.blade.php`.
  `resources/views/components/layouts/app.blade.php` holds the only `<head>`, navbar and footer and
  loads the stylesheet with `@vite(['resources/css/app.css', 'resources/js/app.js'])`. Student pages
  use `<x-layouts.app title="...">`; course pages `@extends('layouts.app')`, whose layout renders
  that same component. The navbar in `resources/views/partials/navbar.blade.php` shows both
  registers and a sign-out button to a signed-in account, and sign-in and registration to a visitor.
- Styling: `resources/css/app.css` imports Tailwind, points `@source` at the pagination views and
  the compiled Blade, and defines the `.navbar`, `.brand`, `.footer`, `.active` and `.error`
  components the markup keeps; the views themselves are styled with Tailwind utility classes.
  `vite.config.js` feeds that file and `resources/js/app.js` into Laravel's Vite plugin with
  Tailwind's, and `package.json` holds the `dev` and `build` scripts.
- Each resource has one form partial — `student/_form.blade.php`, reached through the
  `resources/views/components/students/form.blade.php` component, and `course/_form.blade.php`,
  included directly by the create and edit pages. Inputs, textareas, alerts and delete buttons are
  the Blade components in `resources/views/components/`.
- `database/migrations/` holds the users table and the two register tables, plus the two added for
  accounts: `2026_11_29_021929_add_role_to_user.php` and
  `2026_11_29_021930_add_user_id_foreign_key_in_course.php`. `database/seeders/` holds
  `StudentSeeder`, `AdminSeeder`, `StaffSeeder` and `CourseSeeder`, called from `DatabaseSeeder`.

## API

The API answers under `/api` on the same server and serves the same two registers. It is stateless
and unauthenticated: its ten routes carry the `api` middleware group and nothing else.
`routes/api.php` registers them with two `Route::apiResource` calls, and every route name carries an
`api.` prefix — `api.students.index`, `api.courses.destroy`.

| Method | Path | Success |
|---|---|---|
| `GET` | `/api/students`, `/api/courses` | `200`, `{"data": [...]}` |
| `POST` | `/api/students`, `/api/courses` | `201`, the created record |
| `GET` | `/api/students/{student}`, `/api/courses/{course}` | `200`, the record |
| `PUT`, `PATCH` | the same two paths | `200`, the updated record |
| `DELETE` | the same two paths | `204`, empty body |

A body that fails validation answers `422` with the field errors. An id that matches no record, or
one that is not a number, answers `404`. Errors under `/api` are always JSON, because
`bootstrap/app.php` sets `shouldRenderJsonWhen` for the path, so the result does not depend on the
`Accept` header.

A request and its response:

```bash
curl -H 'Accept: application/json' http://127.0.0.1:8000/api/students/2
```

```json
{
  "data": {
    "id": 2,
    "name": "Kavindi Fernando",
    "email": "kavindi.fernando@example.com",
    "phone": "0712345678",
    "address": "45 Galle Road, Colombo 03",
    "date_of_birth": "2003-09-02",
    "age": 23
  }
}
```

A course response carries `created_at` and `updated_at` and has no `age`; a student response carries
`age`, computed from `date_of_birth`, and has no timestamps. `fee` comes back as a string, because
the column is cast to `decimal:2`.

## Tests

`php artisan test` runs the Pest suite on MySQL against the separate database `WorkshopDB_test`,
which `phpunit.xml` sets. The suite is 119 tests and 565 assertions: the create, read, update and
delete paths for both registers, the numeric route patterns and the 404s they produce, sign-in,
registration and sign-out, and the ownership rules — a 403 for another account's course, and the
course list each role receives.

| Create | Command |
|---|---|
| Basic controller | `php artisan make:controller StudentController` |
| Web CRUD controller | `php artisan make:controller StudentController --resource` |
| API CRUD controller | `php artisan make:controller Api/StudentController --api` |
| Model | `php artisan make:model Student` |
| Model with migration | `php artisan make:model Student -m` |
| Migration | `php artisan make:migration create_students_table` |
| Seeder | `php artisan make:seeder StudentSeeder` |
| Factory | `php artisan make:factory StudentFactory --model=Student` |
| Form request | `php artisan make:request Student/StoreStudentRequest` |
| JSON resource | `php artisan make:resource StudentResource` |
| Middleware | `php artisan make:middleware CheckRole` |
| Policy | `php artisan make:policy CoursePolicy --model=Course` |
