<?php

namespace Database\Seeders;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@sekolah.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $teachersData = [
            ['name' => 'Budi Santoso', 'email' => 'guru@sekolah.test', 'nip' => '198501012010011001', 'gender' => 'L', 'phone' => '081234567890'],
            ['name' => 'Siti Aminah', 'email' => 'guru2@sekolah.test', 'nip' => '198703152011012002', 'gender' => 'P', 'phone' => '081234567891'],
            ['name' => 'Agus Wijaya', 'email' => 'guru3@sekolah.test', 'nip' => '199007202014021003', 'gender' => 'L', 'phone' => null],
        ];

        $teachers = [];
        foreach ($teachersData as $item) {
            $user = User::create([
                'name' => $item['name'],
                'email' => $item['email'],
                'password' => Hash::make('password'),
                'role' => 'guru',
            ]);

            $teachers[] = Teacher::create([
                'user_id' => $user->id,
                'nip' => $item['nip'],
                'gender' => $item['gender'],
                'phone' => $item['phone'],
            ]);
        }

        $classXA = SchoolClass::create([
            'name' => 'X-A',
            'grade_level' => 10,
            'homeroom_teacher_id' => $teachers[0]->id,
        ]);
        $classXA->teachers()->sync([$teachers[0]->id, $teachers[1]->id]);

        $classXB = SchoolClass::create([
            'name' => 'X-B',
            'grade_level' => 10,
            'homeroom_teacher_id' => $teachers[1]->id,
        ]);
        $classXB->teachers()->sync([$teachers[1]->id, $teachers[2]->id]);

        $classXIA = SchoolClass::create([
            'name' => 'XI-A',
            'grade_level' => 11,
            'homeroom_teacher_id' => $teachers[2]->id,
        ]);
        $classXIA->teachers()->sync([$teachers[2]->id]);

        $studentNames = [
            'Ahmad Fauzi', 'Bella Safitri', 'Cahyo Pratama', 'Dewi Lestari',
            'Eko Saputra', 'Fitri Handayani', 'Gilang Ramadhan', 'Hana Pertiwi',
            'Indra Kusuma', 'Jihan Nabila', 'Kevin Maulana', 'Laila Rahma',
            'Muhammad Rizky', 'Nadia Putri', 'Oscar Permana',
        ];

        foreach ($studentNames as $i => $name) {
            $num = $i + 1;
            Student::create([
                'nis' => sprintf('2025%04d', $num),
                'name' => $name,
                'gender' => $i % 2 === 0 ? 'L' : 'P',
                'birth_date' => sprintf('2009-%02d-%02d', ($i % 12) + 1, ($i % 20) + 5),
                'address' => "Jl. Pendidikan No. {$num}",
                'status' => 'aktif',
                'school_class_id' => $i < 8 ? $classXA->id : $classXB->id,
            ]);
        }

        Student::create([
            'nis' => '20250016',
            'name' => 'Putra Nonaktif',
            'gender' => 'L',
            'birth_date' => '2009-05-10',
            'address' => 'Jl. Pendidikan No. 16',
            'status' => 'nonaktif',
            'school_class_id' => null,
        ]);
    }
}
