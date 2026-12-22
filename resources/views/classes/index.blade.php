@extends('layouts.app')

@section('title', 'Kelas - Sistem Manajemen Sekolah')

@section('content')
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold">Data Kelas</h1>
        @if (auth()->user()->role === 'admin')
            <button id="btnAdd" type="button" class="rounded bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">Tambah Kelas</button>
        @endif
    </div>

    <div class="mb-4">
        <input id="search" type="search" placeholder="Cari nama kelas..." class="w-full max-w-sm rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div id="alert" class="hidden mb-4 rounded border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700"></div>

    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">Tingkat</th>
                    <th class="px-3 py-2">Wali Kelas</th>
                    <th class="px-3 py-2">Jumlah Guru</th>
                    <th class="px-3 py-2">Jumlah Siswa Aktif</th>
                    @if (auth()->user()->role === 'admin')
                        <th class="px-3 py-2">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <div id="pagination" class="mt-3 flex items-center gap-3 text-sm"></div>

    <div id="modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-lg bg-white p-5">
            <h2 id="modalTitle" class="text-lg font-semibold mb-4">Tambah Kelas</h2>
            <form id="form" class="space-y-3">
                <div>
                    <label class="block text-sm font-medium">Nama Kelas</label>
                    <input id="f-name" type="text" required placeholder="Mis. X-A" class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-name" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Tingkat (1-12)</label>
                    <input id="f-grade_level" type="number" min="1" max="12" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-grade_level" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Wali Kelas</label>
                    <select id="f-homeroom_teacher_id" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Wali Kelas</option>
                    </select>
                    <div id="err-homeroom_teacher_id" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Guru Pengajar</label>
                    <div id="teacherCheckboxes" class="max-h-40 overflow-y-auto rounded border border-slate-300 p-2 space-y-1 text-sm"></div>
                    <div id="err-teacher_ids" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" id="btnCancel" class="rounded border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const isAdmin = @json(auth()->user()->role === 'admin');
            let page = 1;
            let search = '';
            let editingId = null;

            const tbody = document.getElementById('tbody');
            const pagination = document.getElementById('pagination');
            const alert = document.getElementById('alert');
            const modal = document.getElementById('modal');
            const form = document.getElementById('form');
            const fName = document.getElementById('f-name');
            const fGradeLevel = document.getElementById('f-grade_level');
            const fHomeroom = document.getElementById('f-homeroom_teacher_id');
            const teacherCheckboxes = document.getElementById('teacherCheckboxes');

            function showAlert(message) {
                alert.textContent = message;
                alert.classList.remove('hidden');
            }

            function hideAlert() {
                alert.classList.add('hidden');
                alert.textContent = '';
            }

            function clearErrors() {
                document.querySelectorAll('[id^="err-"]').forEach(el => el.textContent = '');
            }

            async function loadOptions() {
                const res = await api('/api/options');
                if (!res.ok) return;
                const teachers = res.data.teachers || [];

                fHomeroom.replaceChildren();
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih Wali Kelas';
                fHomeroom.appendChild(placeholder);

                teacherCheckboxes.replaceChildren();

                teachers.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = String(t.id);
                    opt.textContent = `${t.nip} - ${t.name}`;
                    fHomeroom.appendChild(opt);

                    const label = document.createElement('label');
                    label.className = 'flex items-center gap-2';
                    const cb = document.createElement('input');
                    cb.type = 'checkbox';
                    cb.name = 'teacher_ids[]';
                    cb.value = String(t.id);
                    const span = document.createElement('span');
                    span.textContent = `${t.nip} - ${t.name}`;
                    label.append(cb, span);
                    teacherCheckboxes.appendChild(label);
                });
            }

            function renderRows(items) {
                tbody.replaceChildren();
                if (items.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = isAdmin ? 6 : 5;
                    td.className = 'px-3 py-4 text-center text-slate-500';
                    td.textContent = 'Belum ada data kelas.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }
                items.forEach(c => {
                    const tr = document.createElement('tr');
                    tr.className = 'border-t border-slate-100';
                    const cells = [
                        c.name,
                        String(c.grade_level),
                        c.homeroom_teacher,
                        String(c.teachers_count),
                        String(c.active_students_count),
                    ];
                    cells.forEach(text => {
                        const td = document.createElement('td');
                        td.className = 'px-3 py-2';
                        td.textContent = text;
                        tr.appendChild(td);
                    });
                    if (isAdmin) {
                        const td = document.createElement('td');
                        td.className = 'px-3 py-2 whitespace-nowrap';
                        const edit = document.createElement('button');
                        edit.innerHTML = window.ICONS.edit;
                        edit.title = 'Edit';
                        edit.setAttribute('aria-label', 'Edit');
                        edit.className = 'inline-flex items-center justify-center rounded mr-3 text-blue-600 hover:text-blue-800';
                        edit.addEventListener('click', () => openModal(c.id));
                        const del = document.createElement('button');
                        del.innerHTML = window.ICONS.trash;
                        del.title = 'Hapus';
                        del.setAttribute('aria-label', 'Hapus');
                        del.className = 'inline-flex items-center justify-center text-red-600 hover:text-red-800';
                        del.addEventListener('click', () => remove(c.id));
                        td.append(edit, del);
                        tr.appendChild(td);
                    }
                    tbody.appendChild(tr);
                });
            }

            function renderPagination(p) {
                pagination.replaceChildren();
                if (p.last_page <= 1) return;
                const prev = document.createElement('button');
                prev.textContent = 'Sebelumnya';
                prev.className = 'rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:opacity-50';
                prev.disabled = p.current_page === 1;
                prev.addEventListener('click', () => { page = p.current_page - 1; load(); });
                const info = document.createElement('span');
                info.textContent = `Halaman ${p.current_page} dari ${p.last_page}`;
                const next = document.createElement('button');
                next.textContent = 'Berikutnya';
                next.className = 'rounded border border-slate-300 bg-white px-2 py-1 text-sm disabled:opacity-50';
                next.disabled = p.current_page === p.last_page;
                next.addEventListener('click', () => { page = p.current_page + 1; load(); });
                pagination.append(prev, info, next);
            }

            async function load() {
                hideAlert();
                const res = await api(`/api/classes?page=${page}&search=${encodeURIComponent(search)}`);
                if (!res.ok) {
                    showAlert(res.data?.message || 'Gagal memuat data kelas.');
                    return;
                }
                renderRows(res.data.data);
                renderPagination(res.data);
            }

            async function openModal(id = null) {
                editingId = id;
                clearErrors();
                hideAlert();
                form.reset();
                document.getElementById('modalTitle').textContent = id ? 'Edit Kelas' : 'Tambah Kelas';
                await loadOptions();

                if (id) {
                    const res = await api(`/api/classes/${id}`);
                    if (!res.ok) {
                        showAlert('Gagal mengambil data kelas.');
                        return;
                    }
                    const c = res.data;
                    fName.value = c.name;
                    fGradeLevel.value = String(c.grade_level);
                    fHomeroom.value = String(c.homeroom_teacher_id);
                    const selected = new Set((c.teacher_ids || []).map(Number));
                    teacherCheckboxes.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                        cb.checked = selected.has(Number(cb.value));
                    });
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                editingId = null;
            }

            async function save(e) {
                e.preventDefault();
                clearErrors();
                hideAlert();

                const teacherIds = Array.from(teacherCheckboxes.querySelectorAll('input[type="checkbox"]:checked'))
                    .map(cb => Number(cb.value));

                const payload = {
                    name: fName.value,
                    grade_level: fGradeLevel.value ? Number(fGradeLevel.value) : null,
                    homeroom_teacher_id: fHomeroom.value ? Number(fHomeroom.value) : null,
                    teacher_ids: teacherIds,
                };

                const url = editingId ? `/api/classes/${editingId}` : '/api/classes';
                const method = editingId ? 'PUT' : 'POST';
                const res = await api(url, { method, body: payload });

                if (res.ok) {
                    closeModal();
                    await load();
                    return;
                }

                if (res.status === 422 && res.data?.errors) {
                    Object.entries(res.data.errors).forEach(([field, messages]) => {
                        const key = field.split('.')[0];
                        const el = document.getElementById(`err-${key}`);
                        if (el) el.textContent = messages[0];
                    });
                    return;
                }

                showAlert(res.data?.message || 'Terjadi kesalahan saat menyimpan.');
            }

            async function remove(id) {
                if (!confirm('Yakin ingin menghapus kelas ini?')) return;
                hideAlert();
                const res = await api(`/api/classes/${id}`, { method: 'DELETE' });
                if (res.ok) {
                    await load();
                    return;
                }
                if (res.status === 409) {
                    showAlert(res.data?.message || 'Kelas tidak bisa dihapus.');
                    return;
                }
                showAlert(res.data?.message || 'Terjadi kesalahan saat menghapus.');
            }

            document.getElementById('search').addEventListener('input', (e) => {
                search = e.target.value;
                page = 1;
                load();
            });
            document.getElementById('btnAdd')?.addEventListener('click', () => openModal());
            document.getElementById('btnCancel').addEventListener('click', closeModal);
            form.addEventListener('submit', save);

            load();
        });
    </script>
@endsection
