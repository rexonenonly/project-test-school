@extends('layouts.app')

@section('title', 'Siswa - Sistem Manajemen Sekolah')

@section('content')
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold">Data Siswa</h1>
        @if (auth()->user()->role === 'admin')
            <button id="btnAdd" type="button" class="rounded bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">Tambah Siswa</button>
        @endif
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <input id="search" type="search" placeholder="Cari nama atau NIS..." class="w-full max-w-xs rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        <select id="filterClass" class="rounded border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Kelas</option>
        </select>
        <select id="filterStatus" class="rounded border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
        </select>
    </div>

    <div id="alert" class="hidden mb-4 rounded border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700"></div>

    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2">NIS</th>
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">L/P</th>
                    <th class="px-3 py-2">Kelas</th>
                    <th class="px-3 py-2">Status</th>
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
        <div class="w-full max-w-md rounded-lg bg-white p-5 max-h-[90vh] overflow-y-auto">
            <h2 id="modalTitle" class="text-lg font-semibold mb-4">Tambah Siswa</h2>
            <form id="form" class="space-y-3">
                <div>
                    <label class="block text-sm font-medium">NIS</label>
                    <input id="f-nis" type="text" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-nis" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Nama</label>
                    <input id="f-name" type="text" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-name" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Jenis Kelamin</label>
                    <div class="flex gap-4">
                        <label class="inline-flex items-center gap-1 text-sm"><input type="radio" name="gender" value="L" required> Laki-laki</label>
                        <label class="inline-flex items-center gap-1 text-sm"><input type="radio" name="gender" value="P"> Perempuan</label>
                    </div>
                    <div id="err-gender" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Tanggal Lahir</label>
                    <input id="f-birth_date" type="date" class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-birth_date" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Alamat</label>
                    <textarea id="f-address" rows="2" class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    <div id="err-address" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Status</label>
                    <select id="f-status" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                    <div id="err-status" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Kelas</label>
                    <select id="f-school_class_id" class="w-full rounded border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Tanpa Kelas</option>
                    </select>
                    <div id="err-school_class_id" class="mt-1 text-sm text-red-600"></div>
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
            let classId = '';
            let status = '';
            let editingId = null;

            const tbody = document.getElementById('tbody');
            const pagination = document.getElementById('pagination');
            const alert = document.getElementById('alert');
            const modal = document.getElementById('modal');
            const form = document.getElementById('form');
            const fNis = document.getElementById('f-nis');
            const fName = document.getElementById('f-name');
            const fBirthDate = document.getElementById('f-birth_date');
            const fAddress = document.getElementById('f-address');
            const fStatus = document.getElementById('f-status');
            const fClass = document.getElementById('f-school_class_id');
            const filterClass = document.getElementById('filterClass');
            const filterStatus = document.getElementById('filterStatus');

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
                const classes = res.data.classes || [];

                filterClass.replaceChildren();
                const all = document.createElement('option');
                all.value = '';
                all.textContent = 'Semua Kelas';
                filterClass.appendChild(all);

                fClass.replaceChildren();
                const none = document.createElement('option');
                none.value = '';
                none.textContent = 'Tanpa Kelas';
                fClass.appendChild(none);

                classes.forEach(c => {
                    const opt1 = document.createElement('option');
                    opt1.value = String(c.id);
                    opt1.textContent = c.name;
                    filterClass.appendChild(opt1);

                    const opt2 = document.createElement('option');
                    opt2.value = String(c.id);
                    opt2.textContent = c.name;
                    fClass.appendChild(opt2);
                });
            }

            function renderRows(items) {
                tbody.replaceChildren();
                if (items.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = isAdmin ? 6 : 5;
                    td.className = 'px-3 py-4 text-center text-slate-500';
                    td.textContent = 'Belum ada data siswa.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }
                items.forEach(s => {
                    const tr = document.createElement('tr');
                    tr.className = 'border-t border-slate-100';
                    const cells = [
                        s.nis,
                        s.name,
                        s.gender,
                        s.class_name || '-',
                        s.status,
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
                        edit.addEventListener('click', () => openModal(s.id));
                        const del = document.createElement('button');
                        del.innerHTML = window.ICONS.trash;
                        del.title = 'Hapus';
                        del.setAttribute('aria-label', 'Hapus');
                        del.className = 'inline-flex items-center justify-center text-red-600 hover:text-red-800';
                        del.addEventListener('click', () => remove(s.id));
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
                const params = new URLSearchParams({ page: String(page), search });
                if (classId) params.set('class_id', classId);
                if (status) params.set('status', status);
                const res = await api(`/api/students?${params.toString()}`);
                if (!res.ok) {
                    showAlert(res.data?.message || 'Gagal memuat data siswa.');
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
                await loadOptions();
                document.getElementById('modalTitle').textContent = id ? 'Edit Siswa' : 'Tambah Siswa';

                if (id) {
                    const res = await api(`/api/students/${id}`);
                    if (!res.ok) {
                        showAlert('Gagal mengambil data siswa.');
                        return;
                    }
                    const s = res.data;
                    fNis.value = s.nis;
                    fName.value = s.name;
                    fBirthDate.value = s.birth_date || '';
                    fAddress.value = s.address || '';
                    fStatus.value = s.status;
                    fClass.value = s.school_class_id ? String(s.school_class_id) : '';
                    const genderEl = form.querySelector(`input[name="gender"][value="${s.gender}"]`);
                    if (genderEl) genderEl.checked = true;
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
                const payload = {
                    nis: fNis.value,
                    name: fName.value,
                    gender: form.querySelector('input[name="gender"]:checked')?.value ?? null,
                    birth_date: fBirthDate.value || null,
                    address: fAddress.value || null,
                    status: fStatus.value,
                    school_class_id: fClass.value ? Number(fClass.value) : null,
                };

                const url = editingId ? `/api/students/${editingId}` : '/api/students';
                const method = editingId ? 'PUT' : 'POST';
                const res = await api(url, { method, body: payload });

                if (res.ok) {
                    closeModal();
                    await load();
                    return;
                }

                if (res.status === 422 && res.data?.errors) {
                    Object.entries(res.data.errors).forEach(([field, messages]) => {
                        const el = document.getElementById(`err-${field}`);
                        if (el) el.textContent = messages[0];
                    });
                    return;
                }

                showAlert(res.data?.message || 'Terjadi kesalahan saat menyimpan.');
            }

            async function remove(id) {
                if (!confirm('Yakin ingin menghapus siswa ini?')) return;
                hideAlert();
                const res = await api(`/api/students/${id}`, { method: 'DELETE' });
                if (res.ok) {
                    await load();
                    return;
                }
                showAlert(res.data?.message || 'Terjadi kesalahan saat menghapus.');
            }

            document.getElementById('search').addEventListener('input', (e) => {
                search = e.target.value;
                page = 1;
                load();
            });
            filterClass.addEventListener('change', (e) => {
                classId = e.target.value;
                page = 1;
                load();
            });
            filterStatus.addEventListener('change', (e) => {
                status = e.target.value;
                page = 1;
                load();
            });
            document.getElementById('btnAdd')?.addEventListener('click', () => openModal());
            document.getElementById('btnCancel').addEventListener('click', closeModal);
            form.addEventListener('submit', save);

            loadOptions().then(load);
        });
    </script>
@endsection
