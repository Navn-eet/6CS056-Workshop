<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function index()
    {
        return view('student.list');
    }

    public function data(Request $request)
    {
        $search = $request->query('search');
        $page = max(1, (int) $request->query('page', 1));

        $query = Student::query();

        if (is_string($search) && trim($search) !== '') {
            $search = trim($search);
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / 5));
        $page = min(max(1, $page), $lastPage);

        $students = $query->orderBy('id')
            ->skip(($page - 1) * 5)
            ->take(5)
            ->get(['id', 'name', 'email', 'phone']);

        return response()->json([
            'students' => $students,
            'current_page' => $page,
            'last_page' => $lastPage,
        ]);
    }

    public function create()
    {
        return view('student.create');
    }

    public function store(Request $request)
    {
        try {
            $student = Student::create($request->validate($this->rules()));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'That email is already registered.',
            ]);
        }

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }

    public function show(Student $student)
    {
        return view('student.detail', ['student' => $student]);
    }

    public function edit(Student $student)
    {
        return view('student.edit', ['student' => $student]);
    }

    public function update(Request $request, Student $student)
    {
        try {
            $student->update($request->validate($this->rules($student)));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'That email is already registered.',
            ]);
        }

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }

    private function rules(?Student $student = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('students')->ignore($student?->id),
            ],
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date|before_or_equal:today',
        ];
    }
}
