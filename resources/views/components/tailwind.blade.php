{{-- CSS Tailwind hasil build untuk satu halaman (konfigurasi di resources/tailwind/pages/{page}.cjs). Taruh tepat sebelum </head>. --}}
@props(['page'])
<link rel="stylesheet" href="{{ \App\Support\TailwindCss::url($page) }}">
