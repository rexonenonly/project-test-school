<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassTest extends TestCase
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

    private function makeTeacher(string $name = 'Guru'): Teacher
    {
        $user = User::factory()->create(['role' => 'guru', 'name' => $name]);

        return Teacher::create([
            'user_id' => $user->id,
            'nip' => fake()->unique()->numerify('############'),
            'gender' => 'L',
        ]);
    }

    public function test_guest_ditolak_pada_api_classes(): void
    {
        $this->getJson('/api/classes')->assertUnauthorized();
    }

    public function test_admin_bisa_membuat_kelas_dan_wali_otomatis_masuk_pengajar(): void
    {
        $wali = $this->makeTeacher('Wali');
        $pengajar = $this->makeTeacher('Pengajar');

        $response = $this->actingAs($this->admin())->postJson('/api/classes', [
            'name' => 'X-A',
            'grade_level' => 10,
            'homeroom_teacher_id' => $wali->id,
            'teacher_ids' => [$pengajar->id],
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', 'X-A')
            ->assertJsonPath('teachers_count', 2);

        $this->assertDatabaseHas('school_class_teacher', ['teacher_id' => $wali->id]);
        $this->assertDatabaseHas('school_class_teacher', ['teacher_id' => $pengajar->id]);
    }

    public function test_kelas_tanpa_wali_mengembalikan_422(): void
    {
        $response = $this->actingAs($this->admin())->postJson('/api/classes', [
            'name' => 'X-A',
            'grade_level' => 10,
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('homeroom_teacher_id');
    }

    public function test_nama_kelas_duplikat_mengembalikan_422(): void
    {
        $wali = $this->makeTeacher();
        SchoolClass::create(['name' => 'X-A', 'grade_level' => 10, 'homeroom_teacher_id' => $wali->id]);

        $response = $this->actingAs($this->admin())->postJson('/api/classes', [
            'name' => 'X-A',
            'grade_level' => 10,
            'homeroom_teacher_id' => $wali->id,
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_update_kelas_tanpa_mengganti_nama_sukses(): void
    {
        $wali = $this->makeTeacher();
        $pengajar = $this->makeTeacher('Pengajar');
        $class = SchoolClass::create(['name' => 'X-A', 'grade_level' => 10, 'homeroom_teacher_id' => $wali->id]);

        $response = $this->actingAs($this->admin())->putJson("/api/classes/{$class->id}", [
            'name' => 'X-A',
            'grade_level' => 11,
            'homeroom_teacher_id' => $wali->id,
            'teacher_ids' => [$pengajar->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('grade_level', 11)
            ->assertJsonPath('teachers_count', 2);
    }

    public function test_hapus_kelas_berisi_siswa_aktif_mengembalikan_409(): void
    {
        $wali = $this->makeTeacher();
        $class = SchoolClass::create(['name' => 'X-A', 'grade_level' => 10, 'homeroom_teacher_id' => $wali->id]);

        Student::create([
            'nis' => '20250001',
            'name' => 'Siswa Aktif',
            'gender' => 'L',
            'status' => 'aktif',
            'school_class_id' => $class->id,
        ]);

        $response = $this->actingAs($this->admin())->deleteJson("/api/classes/{$class->id}");

        $response->assertConflict()->assertJsonPath('message', 'Kelas masih memiliki 1 siswa aktif.');
        $this->assertDatabaseHas('school_classes', ['id' => $class->id]);
    }

    public function test_hapus_kelas_kosong_sukses(): void
    {
        $wali = $this->makeTeacher();
        $class = SchoolClass::create(['name' => 'XI-A', 'grade_level' => 11, 'homeroom_teacher_id' => $wali->id]);
        $class->teachers()->sync([$wali->id]);

        $this->actingAs($this->admin())->deleteJson("/api/classes/{$class->id}")->assertNoContent();

        $this->assertDatabaseMissing('school_classes', ['id' => $class->id]);
        $this->assertDatabaseMissing('school_class_teacher', ['school_class_id' => $class->id]);
    }

    public function test_hapus_kelas_berisi_siswa_nonaktif_saja_sukses_dan_nullify(): void
    {
        $wali = $this->makeTeacher();
        $class = SchoolClass::create(['name' => 'XI-B', 'grade_level' => 11, 'homeroom_teacher_id' => $wali->id]);

        $student = Student::create([
            'nis' => '20250099',
            'name' => 'Siswa Nonaktif',
            'gender' => 'P',
            'status' => 'nonaktif',
            'school_class_id' => $class->id,
        ]);

        $this->actingAs($this->admin())->deleteJson("/api/classes/{$class->id}")->assertNoContent();

        $this->assertDatabaseMissing('school_classes', ['id' => $class->id]);
        $this->assertNull($student->fresh()->school_class_id);
    }

    public function test_guru_tidak_bisa_tambah_ubah_hapus_kelas(): void
    {
        $wali = $this->makeTeacher();
        $class = SchoolClass::create(['name' => 'X-A', 'grade_level' => 10, 'homeroom_teacher_id' => $wali->id]);
        $guru = $this->guru();

        $this->actingAs($guru)->postJson('/api/classes', [
            'name' => 'X-B',
            'grade_level' => 10,
            'homeroom_teacher_id' => $wali->id,
        ])->assertForbidden();

        $this->actingAs($guru)->putJson("/api/classes/{$class->id}", [
            'name' => 'X-A',
            'grade_level' => 10,
            'homeroom_teacher_id' => $wali->id,
        ])->assertForbidden();

        $this->actingAs($guru)->deleteJson("/api/classes/{$class->id}")->assertForbidden();
    }

    public function test_guru_bisa_melihat_daftar_kelas(): void
    {
        $wali = $this->makeTeacher();
        SchoolClass::create(['name' => 'X-A', 'grade_level' => 10, 'homeroom_teacher_id' => $wali->id]);

        $this->actingAs($this->guru())->getJson('/api/classes')->assertOk()->assertJsonCount(1, 'data');
    }
}
