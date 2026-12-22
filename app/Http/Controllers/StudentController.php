<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $classId = $request->query('class_id');
        $status = $request->query('status');

        $students = Student::query()
            ->with('schoolClass')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('nis', 'ilike', "%{$search}%");
                });
            })
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Student $student) => $this->present($student));

        return response()->json($students);
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $student = Student::create($request->validated());

        return response()->json($this->present($student->load('schoolClass')), 201);
    }

    public function show(Student $student): JsonResponse
    {
        return response()->json($this->present($student->load('schoolClass')));
    }

    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $student->update($request->validated());

        return response()->json($this->present($student->fresh()->load('schoolClass')));
    }

    public function destroy(Student $student): Response
    {
        $student->delete();

        return response()->noContent();
    }

    private function present(Student $student): array
    {
        return [
            'id' => $student->id,
            'nis' => $student->nis,
            'name' => $student->name,
            'gender' => $student->gender,
            'birth_date' => $student->birth_date?->format('Y-m-d'),
            'address' => $student->address,
            'status' => $student->status,
            'school_class_id' => $student->school_class_id,
            'class_name' => $student->schoolClass?->name,
        ];
    }
}
