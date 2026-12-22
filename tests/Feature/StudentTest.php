<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function guru(): User
    {
        return User::factory()->create(['role' => 'guru']);
    }

    private function makeClass(string $name = 'X-A'): SchoolClass
    {
        $user = User::factory()->create(['role' => 'guru']);
        $teacher = Teacher::create([
            'user_id' => $user->id,
            'nip' => fake()->unique()->numerify('############'),
            'gender' => 'L',
        ]);

        return SchoolClass::create([
            'name' => $name,
            'grade_level' => 10,
            'homeroom_teacher_id' => $teacher->id,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nis' => '20250001',
            'name' => 'Ahmad Fauzi',
            'gender' => 'L',
            'birth_date' => '2009-05-10',
            'address' => 'Jl. Pendidikan No. 1',
            'status' => 'aktif',
            'school_class_id' => null,
        ], $overrides);
    }

    public function test_guest_ditolak_pada_api_students(): void
    {
        $this->getJson('/api/students')->assertUnauthorized();
    }

    public function test_admin_bisa_menambah_siswa(): void
    {
        $class = $this->makeClass();

        $response = $this->actingAs($this->admin())
            ->postJson('/api/students', $this->payload(['school_class_id' => $class->id]));

        $response->assertCreated()
            ->assertJsonPath('nis', '20250001')
            ->assertJsonPath('class_name', 'X-A');

        $this->assertDatabaseHas('students', ['nis' => '20250001', 'school_class_id' => $class->id]);
    }

    public function test_nis_duplikat_mengembalikan_422(): void
    {
        $class = $this->makeClass();
        Student::create($this->payload(['school_class_id' => $class->id]));

        $response = $this->actingAs($this->admin())
            ->postJson('/api/students', $this->payload(['school_class_id' => $class->id]));

        $response->assertUnprocessable()->assertJsonValidationErrors('nis');
    }

    public function test_siswa_aktif_tanpa_kelas_mengembalikan_422(): void
    {
        $response = $this->actingAs($this->admin())
            ->postJson('/api/students', $this->payload(['status' => 'aktif', 'school_class_id' => null]));

        $response->assertUnprocessable()->assertJsonValidationErrors('school_class_id');
    }

    public function test_siswa_nonaktif_boleh_tanpa_kelas(): void
    {
        $response = $this->actingAs($this->admin())
            ->postJson('/api/students', $this->payload(['status' => 'nonaktif', 'school_class_id' => null]));

        $response->assertCreated();
    }

    public function test_tanggal_lahir_harus_sebelum_hari_ini(): void
    {
        $class = $this->makeClass();

        $response = $this->actingAs($this->admin())
            ->postJson('/api/students', $this->payload([
                'school_class_id' => $class->id,
                'birth_date' => now()->addDay()->toDateString(),
            ]));

        $response->assertUnprocessable()->assertJsonValidationErrors('birth_date');
    }

    public function test_pindah_kelas_mengganti_kelas_siswa(): void
    {
        $classA = $this->makeClass('X-A');
        $classB = $this->makeClass('X-B');
        $student = Student::create($this->payload(['school_class_id' => $classA->id]));

        $this->actingAs($this->admin())
            ->putJson("/api/students/{$student->id}", $this->payload([
                'nis' => $student->nis,
                'school_class_id' => $classB->id,
            ]))
            ->assertOk()
            ->assertJsonPath('class_name', 'X-B');

        $this->assertSame($classB->id, $student->fresh()->school_class_id);
        $this->assertSame(0, $classA->students()->count());
        $this->assertSame(1, $classB->students()->count());
    }

    public function test_update_tanpa_mengganti_nis_sukses(): void
    {
        $class = $this->makeClass();
        $student = Student::create($this->payload(['school_class_id' => $class->id]));

        $this->actingAs($this->admin())
            ->putJson("/api/students/{$student->id}", $this->payload([
                'nis' => $student->nis,
                'name' => 'Nama Diubah',
                'school_class_id' => $class->id,
            ]))
            ->assertOk()
            ->assertJsonPath('name', 'Nama Diubah');
    }

    public function test_admin_bisa_menghapus_siswa(): void
    {
        $class = $this->makeClass();
        $student = Student::create($this->payload(['school_class_id' => $class->id]));

        $this->actingAs($this->admin())->deleteJson("/api/students/{$student->id}")->assertNoContent();

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_cari_dan_filter_siswa(): void
    {
        $classA = $this->makeClass('X-A');
        $classB = $this->makeClass('X-B');
        Student::create($this->payload(['nis' => '20250001', 'name' => 'Ahmad Fauzi', 'school_class_id' => $classA->id]));
        Student::create($this->payload(['nis' => '20250002', 'name' => 'Bella Safitri', 'gender' => 'P', 'school_class_id' => $classB->id]));
        Student::create($this->payload(['nis' => '20250003', 'name' => 'Cahyo', 'status' => 'nonaktif', 'school_class_id' => null]));

        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/api/students?search=ahmad')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($admin)->getJson('/api/students?search=20250002')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($admin)->getJson("/api/students?class_id={$classB->id}")->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($admin)->getJson('/api/students?status=nonaktif')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_pagination_maks_10_per_halaman(): void
    {
        $class = $this->makeClass();
        for ($i = 1; $i <= 12; $i++) {
            Student::create($this->payload([
                'nis' => sprintf('2025%04d', $i),
                'name' => "Siswa {$i}",
                'school_class_id' => $class->id,
            ]));
        }

        $response = $this->actingAs($this->admin())->getJson('/api/students');

        $response->assertOk()->assertJsonCount(10, 'data');
        $response->assertJsonPath('total', 12);
    }

    public function test_guru_tidak_bisa_tambah_ubah_hapus_siswa(): void
    {
        $class = $this->makeClass();
        $student = Student::create($this->payload(['school_class_id' => $class->id]));
        $guru = $this->guru();

        $this->actingAs($guru)->postJson('/api/students', $this->payload([
            'nis' => '20259999',
            'school_class_id' => $class->id,
        ]))->assertForbidden();

        $this->actingAs($guru)->putJson("/api/students/{$student->id}", $this->payload([
            'nis' => $student->nis,
            'school_class_id' => $class->id,
        ]))->assertForbidden();

        $this->actingAs($guru)->deleteJson("/api/students/{$student->id}")->assertForbidden();
    }

    public function test_guru_bisa_melihat_daftar_siswa(): void
    {
        $class = $this->makeClass();
        Student::create($this->payload(['school_class_id' => $class->id]));

        $this->actingAs($this->guru())->getJson('/api/students')->assertOk()->assertJsonCount(1, 'data');
    }
}
