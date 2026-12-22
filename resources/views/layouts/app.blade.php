<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Manajemen Sekolah')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    <nav class="bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <span class="font-semibold text-slate-900">SMS</span>
                <a href="{{ route('students.index') }}" class="text-sm hover:text-blue-600 {{ request()->routeIs('students.*') ? 'font-semibold text-blue-600' : '' }}">Siswa</a>
                <a href="{{ route('teachers.index') }}" class="text-sm hover:text-blue-600 {{ request()->routeIs('teachers.*') ? 'font-semibold text-blue-600' : '' }}">Guru</a>
                <a href="{{ route('classes.index') }}" class="text-sm hover:text-blue-600 {{ request()->routeIs('classes.*') ? 'font-semibold text-blue-600' : '' }}">Kelas</a>
                <a href="{{ route('reports.index') }}" class="text-sm hover:text-blue-600 {{ request()->routeIs('reports.*') ? 'font-semibold text-blue-600' : '' }}">Laporan</a>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="text-slate-600">
                    {{ auth()->user()->name }}
                    <span class="ml-1 px-2 py-0.5 rounded bg-slate-200 text-xs uppercase">{{ auth()->user()->role }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-red-600 hover:underline">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 py-6">
        @yield('content')
    </main>
</body>
</html>
