<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;

class OptionController extends Controller
{
    public function index(): JsonResponse
    {
        $teachers = Teacher::with('user')
            ->get()
            ->sortBy(fn (Teacher $teacher) => $teacher->user->name)
            ->map(fn (Teacher $teacher) => [
                'id' => $teacher->id,
                'name' => $teacher->user->name,
                'nip' => $teacher->nip,
            ])
            ->values();

        $classes = SchoolClass::orderBy('grade_level')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'teachers' => $teachers,
            'classes' => $classes,
        ]);
    }
}
