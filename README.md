# 6CS056 Workshop 3 — Training Institute

A Laravel admin application for a training institute, written as coursework for 6CS056 Workshop 3.
It keeps two registers, students and courses, each with list, detail, create, edit and delete pages,
on Blade, backed by MySQL. Workshop 1 answered every request from a closure in `routes/web.php` and
Workshop 2 moved each one onto a controller; this version adds a JSON API over the same two
registers and leaves the web pages as they were. Work on the `workshop-03` branch.

## Requirements

- PHP 8.3 or newer, with Composer 2; tested on PHP 8.5.4.
- MySQL 8, reachable at `127.0.0.1:3306`.
- No Node, and no asset build. Every page serves `public/css/app.css` through `asset()`, and no view
  uses `@vite`.

## Clone and install

```bash
git clone https://github.com/Navn-eet/6CS056-Workshop.git
cd 6CS056-Workshop
git switch workshop-03
composer install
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

## Start it

```bash
php artisan migrate --seed
php artisan serve
```

Then open <http://127.0.0.1:8000>. The seeder leaves six students and six courses; one of the
courses, Digital Marketing, is inactive.

## Commands

```bash
php artisan test --compact                    # run the Pest suite
vendor/bin/pint --dirty                       # format the PHP files you changed
curl -H 'Accept: application/json' http://127.0.0.1:8000/api/students
```

## Structure

- `app/Http/Controllers/StudentController.php` and `CourseController.php` hold the seven resource
  actions — `index`, `create`, `store`, `show`, `edit`, `update`, `destroy` — plus one private
  `rules()` method each, called from both `store` and `update`.
- `app/Http/Controllers/Api/StudentController.php` and `CourseController.php` hold the five actions
  the API exposes — `index`, `store`, `show`, `update`, `destroy` — and take a FormRequest rather
  than a `rules()` method.
- `app/Http/Requests/Student/` and `app/Http/Requests/Course/` hold one `Store` and one `Update`
  request per resource. Those requests hold the validation rules the API enforces.
- `app/Http/Resources/StudentResource.php` and `CourseResource.php` decide the JSON shape; no API
  controller assembles a response array by hand.
- `routes/web.php` is two `Route::resource` lines and `/`; `routes/api.php` is two
  `Route::apiResource` lines, each named with its own prefix.
- `resources/views/components/layouts/app.blade.php` holds the only `<head>`, navbar and footer and
  loads `public/css/app.css` with `asset()`. Student pages use `<x-layouts.app title="...">`; course
  pages `@extends('layouts.app')`, whose layout renders that same component.
- Each resource has one `_form` partial — `student/_form.blade.php`, `course/_form.blade.php`.
  Inputs, textareas, alerts and delete buttons are the Blade components in
  `resources/views/components/`.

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

`php artisan test` runs the Pest suite: 107 tests and 522 assertions against the MySQL database
`WorkshopDB_test`. The web pages are covered by `tests/Feature/StudentCrudTest.php` and
`CourseCrudTest.php`; the API by `tests/Feature/Api/StudentApiTest.php` and `CourseApiTest.php`.
