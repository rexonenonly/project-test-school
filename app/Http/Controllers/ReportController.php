<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    public function studentsByClass(Request $request): JsonResponse
    {
        return response()->json($this->classes($request)
            ->map(fn (SchoolClass $class) => [
                'class' => $this->presentClass($class),
                'homeroom_teacher' => $this->presentTeacher($class->homeroomTeacher),
                'students' => $class->students
                    ->where('status', 'aktif')
                    ->sortBy('name')
                    ->values()
                    ->map(fn (Student $student) => [
                        'nis' => $student->nis,
                        'name' => $student->name,
                        'gender' => $student->gender,
                    ]),
            ])
            ->values());
    }

    public function teachersByClass(Request $request): JsonResponse
    {
        return response()->json($this->classes($request)
            ->map(fn (SchoolClass $class) => [
                'class' => $this->presentClass($class),
                'homeroom_teacher' => $this->presentTeacher($class->homeroomTeacher),
                'teachers' => $class->teachers
                    ->sortBy(fn (Teacher $teacher) => $teacher->user->name)
                    ->values()
                    ->map(fn (Teacher $teacher) => [
                        'nip' => $teacher->nip,
                        'name' => $teacher->user->name,
                        'role' => $teacher->id === $class->homeroom_teacher_id ? 'Wali' : 'Pengajar',
                    ]),
            ])
            ->values());
    }

    public function studentsHomeroom(Request $request): JsonResponse
    {
        return $this->studentsByClass($request);
    }

    private function classes(Request $request): Collection
    {
        return SchoolClass::query()
            ->with(['homeroomTeacher.user', 'students', 'teachers.user'])
            ->when($request->query('class_id'), fn ($query, $classId) => $query->where('id', $classId))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
    }

    private function presentClass(SchoolClass $class): array
    {
        return [
            'id' => $class->id,
            'name' => $class->name,
            'grade_level' => $class->grade_level,
        ];
    }

    private function presentTeacher(Teacher $teacher): array
    {
        return [
            'id' => $teacher->id,
            'nip' => $teacher->nip,
            'name' => $teacher->user->name,
        ];
    }
}
