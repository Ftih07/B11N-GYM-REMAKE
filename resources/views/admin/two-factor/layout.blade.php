{{-- Layout halaman 2FA panel admin (SEC-18). Dipakai dengan @extends('admin.two-factor.layout'). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') - B1NG Empire Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/Logo/empire.png') }}">
    <x-tailwind page="admin-2fa" />
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 antialiased flex items-center justify-center px-4 py-10">
    <main class="w-full max-w-md">
        <div class="flex flex-col items-center mb-6">
            <img src="{{ asset('assets/Logo/empire.png') }}" alt="B1NG Empire" class="h-14 w-14">
            <h1 class="mt-3 text-xl font-bold tracking-tight">@yield('title')</h1>
            @hasSection('subtitle')
                <p class="mt-1 text-sm text-gray-500 text-center">@yield('subtitle')</p>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm ring-1 ring-gray-950/5 p-6 space-y-5">
            @yield('content')
        </div>

        <form method="POST" action="{{ route('filament.admin.auth.logout') }}" class="mt-6 text-center">
            @csrf
            <span class="text-sm text-gray-500">Masuk sebagai {{ auth()->user()->email }} ·</span>
            <button type="submit" class="text-sm font-medium text-amber-600 hover:text-amber-500">Keluar</button>
        </form>
    </main>
</body>
</html>
