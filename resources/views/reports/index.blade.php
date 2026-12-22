@extends('layouts.app')

@section('title', 'Laporan - Sistem Manajemen Sekolah')

@section('content')
    <h1 class="text-xl font-semibold mb-4">Laporan</h1>

    <div class="mb-4 flex flex-wrap gap-2">
        <button type="button" data-report="students-by-class" class="report-tab rounded border border-blue-600 bg-blue-600 px-3 py-2 text-sm text-white">Siswa per Kelas</button>
        <button type="button" data-report="teachers-by-class" class="report-tab rounded border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50">Guru per Kelas</button>
        <button type="button" data-report="students-homeroom" class="report-tab rounded border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50">Siswa, Kelas & Wali</button>
        <select id="filterClass" class="ml-auto rounded border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Kelas</option>
        </select>
    </div>

    <div id="alert" class="hidden mb-4 rounded border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700"></div>

    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600">
                <tr id="tableHead"></tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let currentReport = 'students-by-class';
            let classId = '';

            const endpoints = {
                'students-by-class': '/api/reports/students-by-class',
                'teachers-by-class': '/api/reports/teachers-by-class',
                'students-homeroom': '/api/reports/students-homeroom',
            };

            const thead = document.getElementById('tableHead');
            const tbody = document.getElementById('tbody');
            const filterClass = document.getElementById('filterClass');
            const alert = document.getElementById('alert');
            const tabs = document.querySelectorAll('.report-tab');

            const headers = {
                'students-by-class': ['Kelas', 'No', 'NIS', 'Nama', 'L/P'],
                'teachers-by-class': ['Kelas', 'No', 'NIP', 'Nama Guru', 'Keterangan'],
                'students-homeroom': ['Kelas', 'Wali Kelas', 'No', 'NIS', 'Nama Siswa'],
            };

            function showAlert(message) {
                alert.textContent = message;
                alert.classList.remove('hidden');
            }

            function hideAlert() {
                alert.classList.add('hidden');
                alert.textContent = '';
            }

            function setActiveTab() {
                tabs.forEach(btn => {
                    if (btn.dataset.report === currentReport) {
                        btn.classList.add('bg-blue-600', 'text-white', 'border-blue-600');
                        btn.classList.remove('bg-white', 'text-slate-800', 'border-slate-300', 'hover:bg-slate-50');
                    } else {
                        btn.classList.remove('bg-blue-600', 'text-white', 'border-blue-600');
                        btn.classList.add('bg-white', 'text-slate-800', 'border-slate-300', 'hover:bg-slate-50');
                    }
                });
            }

            function renderHeader() {
                thead.replaceChildren();
                headers[currentReport].forEach(text => {
                    const th = document.createElement('th');
                    th.className = 'px-3 py-2';
                    th.textContent = text;
                    thead.appendChild(th);
                });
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
                classes.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = String(c.id);
                    opt.textContent = c.name;
                    filterClass.appendChild(opt);
                });
            }

            function renderRows(data) {
                tbody.replaceChildren();
                if (data.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = headers[currentReport].length;
                    td.className = 'px-3 py-4 text-center text-slate-500';
                    td.textContent = 'Tidak ada data.';
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }

                data.forEach(group => {
                    const members = currentReport === 'teachers-by-class' ? group.teachers : group.students;
                    const rowCount = Math.max(members.length, 1);

                    for (let i = 0; i < rowCount; i++) {
                        const tr = document.createElement('tr');
                        tr.className = 'border-t border-slate-100';

                        if (i === 0) {
                            const classCell = document.createElement('td');
                            classCell.className = 'px-3 py-2 align-top font-medium';
                            classCell.rowSpan = rowCount;
                            classCell.textContent = group.class.name;
                            tr.appendChild(classCell);

                            if (currentReport === 'students-homeroom') {
                                const waliCell = document.createElement('td');
                                waliCell.className = 'px-3 py-2 align-top';
                                waliCell.rowSpan = rowCount;
                                waliCell.textContent = group.homeroom_teacher?.name ?? '-';
                                tr.appendChild(waliCell);
                            }
                        }

                        if (members.length === 0) {
                            const emptyCell = document.createElement('td');
                            emptyCell.className = 'px-3 py-2 text-center text-slate-500';
                            emptyCell.colSpan = headers[currentReport].length - (currentReport === 'students-homeroom' ? 2 : 1);
                            emptyCell.textContent = 'Belum ada siswa';
                            tr.appendChild(emptyCell);
                        } else {
                            const m = members[i];
                            const no = document.createElement('td');
                            no.className = 'px-3 py-2';
                            no.textContent = String(i + 1);
                            tr.appendChild(no);

                            if (currentReport === 'teachers-by-class') {
                                const nip = document.createElement('td');
                                nip.className = 'px-3 py-2';
                                nip.textContent = m.nip;
                                const name = document.createElement('td');
                                name.className = 'px-3 py-2';
                                name.textContent = m.name;
                                const role = document.createElement('td');
                                role.className = 'px-3 py-2';
                                role.textContent = m.role;
                                tr.append(nip, name, role);
                            } else {
                                const nis = document.createElement('td');
                                nis.className = 'px-3 py-2';
                                nis.textContent = m.nis;
                                const name = document.createElement('td');
                                name.className = 'px-3 py-2';
                                name.textContent = m.name;
                                const gender = document.createElement('td');
                                gender.className = 'px-3 py-2';
                                gender.textContent = m.gender;
                                tr.append(nis, name, gender);
                            }
                        }

                        tbody.appendChild(tr);
                    }
                });
            }

            async function load() {
                hideAlert();
                const params = new URLSearchParams();
                if (classId) params.set('class_id', classId);
                const url = `${endpoints[currentReport]}?${params.toString()}`;
                const res = await api(url);
                if (!res.ok) {
                    showAlert(res.data?.message || 'Gagal memuat laporan.');
                    return;
                }
                renderRows(res.data);
            }

            tabs.forEach(btn => {
                btn.addEventListener('click', () => {
                    currentReport = btn.dataset.report;
                    setActiveTab();
                    renderHeader();
                    load();
                });
            });

            filterClass.addEventListener('change', (e) => {
                classId = e.target.value;
                load();
            });

            loadOptions();
            setActiveTab();
            renderHeader();
            load();
        });
    </script>
@endsection
