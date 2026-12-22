<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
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

    private function makeTeacher(string $name, string $nip): Teacher
    {
        $user = User::factory()->create(['role' => 'guru', 'name' => $name]);

        return Teacher::create([
            'user_id' => $user->id,
            'nip' => $nip,
            'gender' => 'L',
        ]);
    }

    private function seedData(): array
    {
        $wali = $this->makeTeacher('Budi Santoso', '198501012010011001');
        $pengajar = $this->makeTeacher('Siti Aminah', '198703152011012002');

        $classA = SchoolClass::create(['name' => 'X-A', 'grade_level' => 10, 'homeroom_teacher_id' => $wali->id]);
        $classB = SchoolClass::create(['name' => 'X-B', 'grade_level' => 10, 'homeroom_teacher_id' => $pengajar->id]);
        $classC = SchoolClass::create(['name' => 'XI-A', 'grade_level' => 11, 'homeroom_teacher_id' => $wali->id]);

        $classA->teachers()->sync([$wali->id, $pengajar->id]);
        $classB->teachers()->sync([$pengajar->id]);
        $classC->teachers()->sync([$wali->id]);

        Student::create(['nis' => '20250002', 'name' => 'Bella Safitri', 'gender' => 'P', 'status' => 'aktif', 'school_class_id' => $classA->id]);
        Student::create(['nis' => '20250001', 'name' => 'Ahmad Fauzi', 'gender' => 'L', 'status' => 'aktif', 'school_class_id' => $classA->id]);
        Student::create(['nis' => '20250003', 'name' => 'Cahyo', 'gender' => 'L', 'status' => 'nonaktif', 'school_class_id' => $classA->id]);

        return ['classA' => $classA, 'classB' => $classB, 'classC' => $classC];
    }

    public function test_guest_ditolak_pada_laporan(): void
    {
        $this->getJson('/api/reports/students-by-class')->assertUnauthorized();
        $this->getJson('/api/reports/teachers-by-class')->assertUnauthorized();
        $this->getJson('/api/reports/students-homeroom')->assertUnauthorized();
    }

    public function test_students_by_class_muncul_tiap_kelas_sekali_dan_hanya_siswa_aktif(): void
    {
        $this->seedData();

        $response = $this->actingAs($this->admin())->getJson('/api/reports/students-by-class');

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(3, $data);

        $names = array_column(array_column($data, 'class'), 'name');
        $this->assertSame(['X-A', 'X-B', 'XI-A'], $names);

        $classA = collect($data)->firstWhere('class.name', 'X-A');
        $this->assertCount(2, $classA['students']);
        $this->assertSame(['Ahmad Fauzi', 'Bella Safitri'], array_column($classA['students'], 'name'));
        $this->assertSame(['L', 'P'], array_column($classA['students'], 'gender'));

        $classB = collect($data)->firstWhere('class.name', 'X-B');
        $this->assertCount(0, $classB['students']);
    }

    public function test_teachers_by_class_menandai_wali_dan_pengajar(): void
    {
        $this->seedData();

        $response = $this->actingAs($this->admin())->getJson('/api/reports/teachers-by-class');

        $response->assertOk();
        $data = $response->json();

        $classA = collect($data)->firstWhere('class.name', 'X-A');
        $this->assertCount(2, $classA['teachers']);
        $roles = array_column($classA['teachers'], 'role');
        $this->assertContains('Wali', $roles);
        $this->assertContains('Pengajar', $roles);
    }

    public function test_students_homeroon_sama_dengan_students_by_class(): void
    {
        $this->seedData();

        $response = $this->actingAs($this->admin())->getJson('/api/reports/students-homeroom');

        $response->assertOk();
        $data = $response->json();
        $this->assertCount(3, $data);
        $classA = collect($data)->firstWhere('class.name', 'X-A');
        $this->assertCount(2, $classA['students']);
        $this->assertArrayHasKey('homeroom_teacher', $classA);
    }

    public function test_filter_class_id_menghasilkan_satu_kelas(): void
    {
        $data = $this->seedData();

        $response = $this->actingAs($this->admin())
            ->getJson("/api/reports/students-by-class?class_id={$data['classB']->id}");

        $response->assertOk()->assertJsonCount(1);
        $response->assertJsonPath('0.class.name', 'X-B');
    }

    public function test_guru_bisa_membaca_laporan(): void
    {
        $this->seedData();

        $this->actingAs($this->guru())->getJson('/api/reports/students-by-class')->assertOk();
        $this->actingAs($this->guru())->getJson('/api/reports/teachers-by-class')->assertOk();
        $this->actingAs($this->guru())->getJson('/api/reports/students-homeroom')->assertOk();
    }
}
