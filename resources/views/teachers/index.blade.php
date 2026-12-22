@extends('layouts.app')

@section('title', 'Guru - Sistem Manajemen Sekolah')

@section('content')
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold">Data Guru</h1>
        @if (auth()->user()->role === 'admin')
            <button id="btnAdd" type="button" class="rounded bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">Tambah Guru</button>
        @endif
    </div>

    <div class="mb-4">
        <input id="search" type="search" placeholder="Cari nama atau NIP..." class="w-full max-w-sm rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
    </div>

    <div id="alert" class="hidden mb-4 rounded border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700"></div>

    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-3 py-2">NIP</th>
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">Email</th>
                    <th class="px-3 py-2">Wali Kelas</th>
                    <th class="px-3 py-2">Jumlah Kelas</th>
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
            <h2 id="modalTitle" class="text-lg font-semibold mb-4">Tambah Guru</h2>
            <form id="form" class="space-y-3">
                <div>
                    <label class="block text-sm font-medium">Nama</label>
                    <input id="f-name" type="text" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-name" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Email</label>
                    <input id="f-email" type="email" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-email" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">Password <small id="passwordHint" class="text-slate-500"></small></label>
                    <input id="f-password" type="password" class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-password" class="mt-1 text-sm text-red-600"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium">NIP</label>
                    <input id="f-nip" type="text" required class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-nip" class="mt-1 text-sm text-red-600"></div>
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
                    <label class="block text-sm font-medium">No. HP</label>
                    <input id="f-phone" type="text" class="w-full rounded border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <div id="err-phone" class="mt-1 text-sm text-red-600"></div>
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
            const fEmail = document.getElementById('f-email');
            const fPassword = document.getElementById('f-password');
            const fNip = document.getElementById('f-nip');
            const fPhone = document.getElementById('f-phone');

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

            function renderRows(items) {
                tbody.replaceChildren();
                if (items.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = isAdmin ? 6 : 5;
                    td.className = 'px-3 py-4 text-center text-slate-500';
                    td.textContent = 'Belum ada data guru.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }
                items.forEach(t => {
                    const tr = document.createElement('tr');
                    tr.className = 'border-t border-slate-100';
                    const cells = [
                        t.nip,
                        t.name,
                        t.email,
                        t.homeroom_classes.length ? t.homeroom_classes.join(', ') : '-',
                        String(t.classes_count),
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
                        edit.addEventListener('click', () => openModal(t.id));
                        const del = document.createElement('button');
                        del.innerHTML = window.ICONS.trash;
                        del.title = 'Hapus';
                        del.setAttribute('aria-label', 'Hapus');
                        del.className = 'inline-flex items-center justify-center text-red-600 hover:text-red-800';
                        del.addEventListener('click', () => remove(t.id));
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
                const res = await api(`/api/teachers?page=${page}&search=${encodeURIComponent(search)}`);
                if (!res.ok) {
                    showAlert(res.data?.message || 'Gagal memuat data guru.');
                    return;
                }
                renderRows(res.data.data);
                renderPagination(res.data);
            }

            function openModal(id = null) {
                editingId = id;
                clearErrors();
                hideAlert();
                form.reset();
                document.getElementById('modalTitle').textContent = id ? 'Edit Guru' : 'Tambah Guru';
                fPassword.required = !id;
                document.getElementById('passwordHint').textContent = id ? '(kosongkan jika tidak diubah)' : '';
                if (id) {
                    api(`/api/teachers/${id}`).then(res => {
                        if (!res.ok) { showAlert('Gagal mengambil data guru.'); return; }
                        const t = res.data;
                        fName.value = t.name;
                        fEmail.value = t.email;
                        fNip.value = t.nip;
                        fPhone.value = t.phone || '';
                        const genderEl = form.querySelector(`input[name="gender"][value="${t.gender}"]`);
                        if (genderEl) genderEl.checked = true;
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                    });
                } else {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }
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
                    name: fName.value,
                    email: fEmail.value,
                    nip: fNip.value,
                    gender: form.querySelector('input[name="gender"]:checked')?.value ?? null,
                    phone: fPhone.value,
                };
                if (fPassword.value) payload.password = fPassword.value;

                const url = editingId ? `/api/teachers/${editingId}` : '/api/teachers';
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
                if (!confirm('Yakin ingin menghapus guru ini?')) return;
                hideAlert();
                const res = await api(`/api/teachers/${id}`, { method: 'DELETE' });
                if (res.ok) {
                    await load();
                    return;
                }
                if (res.status === 409) {
                    showAlert(res.data?.message || 'Guru tidak bisa dihapus.');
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
