@extends('admin.two-factor.layout')

@section('title', 'Verifikasi 2FA')
@section('subtitle', 'Buka aplikasi authenticator, lalu masukkan kode 6 digit untuk akun ini.')

@section('content')
<form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-5">
    @csrf
    <div>
        <label for="code" class="block text-sm font-medium text-gray-700">Kode 6 digit{{ $hasRecoveryCodes ? ' atau kode cadangan' : '' }}</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="20"
            class="mt-1 block w-full rounded-lg border-gray-300 border px-3 py-2.5 text-center text-2xl tracking-[0.4em] font-mono focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 focus:outline-none"
            placeholder="000000">
        @error('code')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <label class="flex items-start gap-2 text-sm text-gray-700">
        <input type="checkbox" name="remember_device" value="1" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
        <span>Ingat perangkat ini selama <b>{{ $user->trusted_device_days }} hari</b> <span class="text-gray-500">(jangan dicentang di komputer umum)</span></span>
    </label>

    <button type="submit" class="w-full rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/50">
        Verifikasi
    </button>

    @if ($user->role === 'admin')
        <p class="text-xs text-gray-500 text-center">Kode authenticator akun admin dipegang pemilik. Hubungi pemilik bila perlu kode.</p>
    @endif
</form>
@endsection
