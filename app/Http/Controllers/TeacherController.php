<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TeacherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $teachers = Teacher::query()
            ->with(['user', 'homeroomClasses'])
            ->withCount('classes')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nip', 'ilike', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'ilike', "%{$search}%"));
                });
            })
            ->orderBy('nip')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Teacher $teacher) => $this->present($teacher));

        return response()->json($teachers);
    }

    public function store(StoreTeacherRequest $request): JsonResponse
    {
        $data = $request->validated();

        $teacher = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'guru',
            ]);

            return Teacher::create([
                'user_id' => $user->id,
                'nip' => $data['nip'],
                'gender' => $data['gender'],
                'phone' => $data['phone'] ?? null,
            ]);
        });

        return response()->json($this->present($teacher->load(['user', 'homeroomClasses'])->loadCount('classes')), 201);
    }

    public function show(Teacher $teacher): JsonResponse
    {
        return response()->json($this->present($teacher->load(['user', 'homeroomClasses'])->loadCount('classes')));
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $teacher) {
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];

            if (! empty($data['password'])) {
                $userData['password'] = $data['password'];
            }

            $teacher->user->update($userData);

            $teacher->update([
                'nip' => $data['nip'],
                'gender' => $data['gender'],
                'phone' => $data['phone'] ?? null,
            ]);
        });

        return response()->json($this->present($teacher->fresh()->load(['user', 'homeroomClasses'])->loadCount('classes')));
    }

    public function destroy(Teacher $teacher): JsonResponse|Response
    {
        $teacher->load('homeroomClasses');

        if ($teacher->homeroomClasses->isNotEmpty()) {
            $className = $teacher->homeroomClasses->first()->name;

            return response()->json([
                'message' => "Guru masih menjadi wali kelas {$className}. Ganti wali kelas dulu.",
            ], 409);
        }

        DB::transaction(function () use ($teacher) {
            $user = $teacher->user;
            $teacher->delete();
            $user->delete();
        });

        return response()->noContent();
    }

    private function present(Teacher $teacher): array
    {
        return [
            'id' => $teacher->id,
            'nip' => $teacher->nip,
            'name' => $teacher->user->name,
            'email' => $teacher->user->email,
            'gender' => $teacher->gender,
            'phone' => $teacher->phone,
            'homeroom_classes' => $teacher->homeroomClasses->pluck('name')->values(),
            'classes_count' => $teacher->classes_count ?? 0,
        ];
    }
}
