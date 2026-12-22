<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSchoolClassRequest;
use App\Http\Requests\UpdateSchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SchoolClassController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $classes = SchoolClass::query()
            ->with(['homeroomTeacher.user'])
            ->withCount([
                'teachers',
                'students as active_students_count' => fn ($q) => $q->where('status', 'aktif'),
            ])
            ->when($search !== '', fn ($q) => $q->where('name', 'ilike', "%{$search}%"))
            ->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (SchoolClass $schoolClass) => $this->present($schoolClass));

        return response()->json($classes);
    }

    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        $data = $request->validated();

        $schoolClass = DB::transaction(function () use ($data) {
            $schoolClass = SchoolClass::create([
                'name' => $data['name'],
                'grade_level' => $data['grade_level'],
                'homeroom_teacher_id' => $data['homeroom_teacher_id'],
            ]);

            $teacherIds = $this->mergedTeacherIds($data['teacher_ids'] ?? [], (int) $data['homeroom_teacher_id']);
            $schoolClass->teachers()->sync($teacherIds);

            return $schoolClass;
        });

        return response()->json($this->presentDetail($schoolClass), 201);
    }

    public function show(SchoolClass $schoolClass): JsonResponse
    {
        return response()->json($this->presentDetail($schoolClass));
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $schoolClass) {
            $schoolClass->update([
                'name' => $data['name'],
                'grade_level' => $data['grade_level'],
                'homeroom_teacher_id' => $data['homeroom_teacher_id'],
            ]);

            $teacherIds = $this->mergedTeacherIds($data['teacher_ids'] ?? [], (int) $data['homeroom_teacher_id']);
            $schoolClass->teachers()->sync($teacherIds);
        });

        return response()->json($this->presentDetail($schoolClass->fresh()));
    }

    public function destroy(SchoolClass $schoolClass): JsonResponse|Response
    {
        $blocked = DB::transaction(function () use ($schoolClass) {
            $activeCount = $schoolClass->students()->where('status', 'aktif')->count();

            if ($activeCount > 0) {
                return $activeCount;
            }

            $schoolClass->delete();

            return 0;
        });

        if ($blocked > 0) {
            return response()->json([
                'message' => "Kelas masih memiliki {$blocked} siswa aktif.",
            ], 409);
        }

        return response()->noContent();
    }

    private function mergedTeacherIds(array $teacherIds, int $homeroomTeacherId): array
    {
        return array_values(array_unique(array_merge(
            array_map('intval', $teacherIds),
            [$homeroomTeacherId],
        )));
    }

    private function present(SchoolClass $schoolClass): array
    {
        return [
            'id' => $schoolClass->id,
            'name' => $schoolClass->name,
            'grade_level' => $schoolClass->grade_level,
            'homeroom_teacher_id' => $schoolClass->homeroom_teacher_id,
            'homeroom_teacher' => $schoolClass->homeroomTeacher->user->name,
            'teachers_count' => $schoolClass->teachers_count ?? 0,
            'active_students_count' => $schoolClass->active_students_count ?? 0,
        ];
    }

    private function presentDetail(SchoolClass $schoolClass): array
    {
        $schoolClass->load(['homeroomTeacher.user', 'teachers'])
            ->loadCount([
                'teachers',
                'students as active_students_count' => fn ($q) => $q->where('status', 'aktif'),
            ]);

        return array_merge($this->present($schoolClass), [
            'teacher_ids' => $schoolClass->teachers->pluck('id')->values(),
        ]);
    }
}
