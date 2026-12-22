# School Management System

Aplikasi manajemen data sekolah (Siswa, Guru, Kelas, dan Laporan) berbasis Laravel 13 dan PostgreSQL.

## Stack

- **Backend:** Laravel 13 (PHP 8.3+), PostgreSQL
- **Frontend:** Blade + Tailwind CSS (Vite) + JavaScript vanilla (`fetch` ke `/api/...`)
- **Autentikasi:** Auth session bawaan Laravel + CSRF + middleware `role` (`admin` / `guru`)
- **Testing:** Feature test PHPUnit

## Prasyarat

- PHP 8.3+ dengan ekstensi `pdo_pgsql` dan `pgsql`
- Composer 2+
- Node.js 18+ dan npm
- PostgreSQL 13+

## Cara Menjalankan

1. Clone repository dan masuk ke folder project:
   ```bash
   git clone https://github.com/rexonenonly/project-test-school.git
   cd project-test-school
   ```

2. Install dependency PHP dan salin konfigurasi environment:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Buat database PostgreSQL untuk aplikasi dan test:
   ```sql
   CREATE DATABASE school_db;
   CREATE DATABASE school_test;
   ```
   Lalu isi `DB_PASSWORD` di `.env` (dan sesuaikan `DB_HOST`, `DB_PORT`, `DB_USERNAME` bila berbeda).

4. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   ```

5. Build aset frontend dan jalankan server:
   ```bash
   npm install && npm run build
   php artisan serve
   ```

Buka `http://127.0.0.1:8000` di browser.

## Akun Demo

Password untuk semua akun demo: `password`

| Role | Email | Hak Akses |
|---|---|---|
| Admin | `admin@sekolah.test` | Baca, tambah, ubah, hapus data + laporan |
| Guru | `guru@sekolah.test` | Hanya baca data + laporan |

Seeder juga menyiapkan 2 guru tambahan (`guru2@sekolah.test`, `guru3@sekolah.test`), 3 kelas (`X-A`, `X-B`, dan `XI-A` yang kosong untuk demo hapus kelas), 15 siswa aktif, dan 1 siswa nonaktif.

## ERD

```mermaid
erDiagram
    users ||--o| teachers : "hasOne"
    teachers ||--o{ school_classes : "homeroom"
    teachers }o--o{ school_classes : "school_class_teacher"
    school_classes ||--o{ students : "hasMany"

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role
    }

    teachers {
        bigint id PK
        bigint user_id FK
        string nip UK
        string gender
        string phone
    }

    school_classes {
        bigint id PK
        string name UK
        smallint grade_level
        bigint homeroom_teacher_id FK
    }

    school_class_teacher {
        bigint school_class_id PK,FK
        bigint teacher_id PK,FK
    }

    students {
        bigint id PK
        string nis UK
        string name
        string gender
        date birth_date
        string address
        string status
        bigint school_class_id FK
    }
```

## Endpoint

### Web

| Method | URL | Keterangan |
|---|---|---|
| GET | `/login` | Halaman login |
| POST | `/login` | Proses login (`throttle:5,1`) |
| POST | `/logout` | Logout |
| GET | `/` | Redirect ke `/students` |
| GET | `/students` | Halaman CRUD Siswa |
| GET | `/teachers` | Halaman CRUD Guru |
| GET | `/classes` | Halaman CRUD Kelas |
| GET | `/reports` | Halaman Laporan |

### API JSON (butuh login; `POST`/`PUT`/`DELETE` khusus `admin`)

| Method | URL | Keterangan |
|---|---|---|
| GET | `/api/teachers` | Daftar guru (cari `search`, pagination 10) |
| POST | `/api/teachers` | Tambah guru + akun user |
| GET | `/api/teachers/{teacher}` | Detail guru |
| PUT | `/api/teachers/{teacher}` | Ubah guru + akun user |
| DELETE | `/api/teachers/{teacher}` | Hapus guru (409 jika masih wali kelas) |
| GET | `/api/classes` | Daftar kelas (cari `search`, pagination 10) |
| POST | `/api/classes` | Tambah kelas + sync pengajar & wali |
| GET | `/api/classes/{schoolClass}` | Detail kelas |
| PUT | `/api/classes/{schoolClass}` | Ubah kelas + sync pengajar & wali |
| DELETE | `/api/classes/{schoolClass}` | Hapus kelas (409 jika ada siswa aktif) |
| GET | `/api/students` | Daftar siswa (cari `search`, filter `class_id` & `status`, pagination 10) |
| POST | `/api/students` | Tambah siswa |
| GET | `/api/students/{student}` | Detail siswa |
| PUT | `/api/students/{student}` | Ubah / pindah kelas siswa |
| DELETE | `/api/students/{student}` | Hapus siswa |
| GET | `/api/options` | Opsi dropdown guru & kelas |
| GET | `/api/reports/students-by-class` | Laporan siswa per kelas (`?class_id=`) |
| GET | `/api/reports/teachers-by-class` | Laporan guru per kelas (`?class_id=`) |
| GET | `/api/reports/students-homeroom` | Laporan siswa, kelas, dan wali (`?class_id=`) |

## Asumsi

- Guru hanya memiliki akses baca.
- Satu guru dapat menjadi wali lebih dari satu kelas.
- Wali kelas otomatis dihitung sebagai pengajar di kelasnya.
- Siswa berstatus `nonaktif` boleh tidak memiliki kelas (`school_class_id = null`).
- Aplikasi tidak menyimpan riwayat pindah kelas.
- Akun guru dibuat dan dikelola oleh Admin melalui menu Guru.

## Testing

Pastikan database `school_test` sudah dibuat di PostgreSQL, lalu jalankan:

```bash
php artisan test
```
