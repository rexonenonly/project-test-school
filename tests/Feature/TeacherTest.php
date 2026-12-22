<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function makeTeacher(array $userAttr = [], array $teacherAttr = []): Teacher
    {
        $user = User::factory()->create(array_merge(['role' => 'guru'], $userAttr));

        return Teacher::create(array_merge([
            'user_id' => $user->id,
            'nip' => fake()->unique()->numerify('############'),
            'gender' => 'L',
            'phone' => '08123456789',
        ], $teacherAttr));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function guru(): User
    {
        return User::factory()->create(['role' => 'guru']);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Guru Baru',
            'email' => 'guru.baru@sekolah.test',
            'password' => 'password123',
            'nip' => '199001012015001001',
            'gender' => 'L',
            'phone' => '081234567890',
        ], $overrides);
    }

    public function test_guest_ditolak_pada_api_teachers(): void
    {
        $this->getJson('/api/teachers')->assertUnauthorized();
    }

    public function test_admin_bisa_melihat_daftar_guru(): void
    {
        $this->makeTeacher(['name' => 'Budi Santoso']);
        $this->makeTeacher(['name' => 'Siti Aminah']);

        $response = $this->actingAs($this->admin())->getJson('/api/teachers');

        $response->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_admin_bisa_mencari_guru_berdasarkan_nama(): void
    {
        $this->makeTeacher(['name' => 'Budi Santoso']);
        $this->makeTeacher(['name' => 'Siti Aminah']);

        $response = $this->actingAs($this->admin())->getJson('/api/teachers?search=budi');

        $response->assertOk()->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'Budi Santoso');
    }

    public function test_admin_bisa_mencari_guru_berdasarkan_nip(): void
    {
        $this->makeTeacher([], ['nip' => '1234567890']);
        $this->makeTeacher([], ['nip' => '9876543210']);

        $response = $this->actingAs($this->admin())->getJson('/api/teachers?search=123');

        $response->assertOk()->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.nip', '1234567890');
    }

    public function test_pagination_maks_10_per_halaman(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->makeTeacher([], ['nip' => sprintf('1990%08d', $i)]);
        }

        $response = $this->actingAs($this->admin())->getJson('/api/teachers');

        $response->assertOk()->assertJsonCount(10, 'data');
        $response->assertJsonPath('total', 12);
        $response->assertJsonPath('last_page', 2);
    }

    public function test_admin_bisa_menambah_guru(): void
    {
        $response = $this->actingAs($this->admin())->postJson('/api/teachers', $this->validPayload());

        $response->assertCreated()
            ->assertJsonPath('nip', '199001012015001001')
            ->assertJsonPath('name', 'Guru Baru');

        $this->assertDatabaseHas('users', ['email' => 'guru.baru@sekolah.test', 'role' => 'guru']);
        $this->assertDatabaseHas('teachers', ['nip' => '199001012015001001']);
    }

    public function test_nip_duplikat_mengembalikan_422(): void
    {
        $this->makeTeacher([], ['nip' => '1234567890']);

        $response = $this->actingAs($this->admin())
            ->postJson('/api/teachers', $this->validPayload(['nip' => '1234567890']));

        $response->assertUnprocessable()->assertJsonPath('errors.nip.0', fn ($m) => str_contains($m, 'nip'));
    }

    public function test_email_duplikat_mengembalikan_422(): void
    {
        $this->makeTeacher(['email' => 'ada@sekolah.test']);

        $response = $this->actingAs($this->admin())
            ->postJson('/api/teachers', $this->validPayload(['email' => 'ada@sekolah.test']));

        $response->assertUnprocessable()->assertJsonPath('errors.email.0', fn ($m) => str_contains($m, 'email'));
    }

    public function test_admin_bisa_update_guru_tanpa_mengganti_nip(): void
    {
        $teacher = $this->makeTeacher(['name' => 'Lama']);

        $response = $this->actingAs($this->admin())
            ->putJson("/api/teachers/{$teacher->id}", [
                'name' => 'Nama Baru',
                'email' => $teacher->user->email,
                'nip' => $teacher->nip,
                'gender' => 'P',
                'phone' => '08987654321',
            ]);

        $response->assertOk()->assertJsonPath('name', 'Nama Baru')->assertJsonPath('nip', $teacher->nip);
        $this->assertDatabaseHas('users', ['id' => $teacher->user_id, 'name' => 'Nama Baru']);
    }

    public function test_update_tanpa_password_tidak_mengubah_password(): void
    {
        $teacher = $this->makeTeacher();
        $originalHash = $teacher->user->password;

        $this->actingAs($this->admin())
            ->putJson("/api/teachers/{$teacher->id}", [
                'name' => $teacher->user->name,
                'email' => $teacher->user->email,
                'nip' => $teacher->nip,
                'gender' => $teacher->gender,
                'phone' => $teacher->phone,
            ])
            ->assertOk();

        $this->assertSame($originalHash, $teacher->user->fresh()->password);
    }

    public function test_admin_bisa_menghapus_guru_yang_bukan_wali(): void
    {
        $teacher = $this->makeTeacher();
        $userId = $teacher->user_id;

        $this->actingAs($this->admin())->deleteJson("/api/teachers/{$teacher->id}")->assertNoContent();

        $this->assertDatabaseMissing('teachers', ['id' => $teacher->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_tidak_bisa_menghapus_guru_yang_masih_wali_kelas(): void
    {
        $teacher = $this->makeTeacher();
        SchoolClass::create([
            'name' => 'X-C',
            'grade_level' => 10,
            'homeroom_teacher_id' => $teacher->id,
        ]);

        $response = $this->actingAs($this->admin())->deleteJson("/api/teachers/{$teacher->id}");

        $response->assertConflict();
        $response->assertJsonPath('message', fn ($m) => str_contains($m, 'wali kelas X-C'));
        $this->assertDatabaseHas('teachers', ['id' => $teacher->id]);
    }

    public function test_guru_tidak_bisa_menambah_guru(): void
    {
        $this->actingAs($this->guru())->postJson('/api/teachers', $this->validPayload())->assertForbidden();
    }

    public function test_guru_tidak_bisa_update_guru(): void
    {
        $teacher = $this->makeTeacher();

        $this->actingAs($this->guru())
            ->putJson("/api/teachers/{$teacher->id}", $this->validPayload(['nip' => $teacher->nip, 'email' => $teacher->user->email]))
            ->assertForbidden();
    }

    public function test_guru_tidak_bisa_menghapus_guru(): void
    {
        $teacher = $this->makeTeacher();

        $this->actingAs($this->guru())->deleteJson("/api/teachers/{$teacher->id}")->assertForbidden();
    }

    public function test_guru_bisa_melihat_daftar_guru(): void
    {
        $this->makeTeacher();

        $this->actingAs($this->guru())->getJson('/api/teachers')->assertOk();
    }
}
