@extends('admin.two-factor.layout')

@section('title', 'Simpan Kode Cadangan')
@section('subtitle', '2FA aktif. Kode di bawah hanya ditampilkan SEKALI ini.')

@section('content')
<div class="rounded-lg bg-amber-50 ring-1 ring-amber-200 p-4 text-sm text-amber-900">
    Bila HP hilang, masuk dengan salah satu kode ini di kolom kode 2FA. Setiap kode hanya bisa dipakai sekali.
    Simpan di tempat aman (dicetak / catatan terkunci), <b>jangan</b> di HP yang sama.
</div>

<ul class="grid grid-cols-2 gap-2 font-mono text-base font-semibold text-center select-all">
    @foreach ($codes as $code)
        <li class="rounded-md bg-gray-100 px-3 py-2">{{ $code }}</li>
    @endforeach
</ul>

<a href="{{ filament()->getPanel('admin')->getUrl() }}"
    class="block w-full rounded-lg bg-amber-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-amber-500">
    Saya sudah menyimpan kodenya, lanjut ke panel
</a>
@endsection
