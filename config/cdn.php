<?php

/*
| Pustaka front-end pihak ketiga (SEC-12). Versi dikunci dan diberi Subresource Integrity:
| bila isi berkas di CDN berubah, browser menolak memuatnya. Dipakai lewat <x-cdn name="..." />.
|
| Mengganti versi: ubah url, lalu hitung ulang hash:
|   curl -s URL | openssl dgst -sha384 -binary | openssl base64 -A
| Entri boleh memakai `local` (path di public/) sebagai ganti url. Tailwind TIDAK lewat sini: CSS-nya di-build
| per halaman (resources/tailwind, `sail npm run build:css`) dan dimuat dengan <x-tailwind page="..." />.
*/

return [
    'alpine' => [
        'type' => 'js',
        'url' => 'https://cdn.jsdelivr.net/npm/alpinejs@3.17.5/dist/cdn.min.js',
        'integrity' => 'sha384-FYLKjwG3aohNhNZoVG8sY/5ntunm+MqylL90Q+rT3OM7AwV9/BKFjk/RjoIpIgsI',
    ],
    'bootstrap-css' => [
        'type' => 'css',
        'url' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css',
        'integrity' => 'sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX',
    ],
    'bootstrap-js' => [
        'type' => 'js',
        'url' => 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js',
        'integrity' => 'sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu',
    ],
    // Swiper 12.2.0: 11.x terkena GHSA-hmx5-qpq5-p643 (prototype pollution, perbaikan 12.1.2+). Bukan 14.x karena
    // 14 hanya mendukung browser 2023+ (Chrome 110 / Safari 16.4); HP lama member masih perlu slider berjalan.
    'swiper-css' => [
        'type' => 'css',
        'url' => 'https://cdn.jsdelivr.net/npm/swiper@12.2.0/swiper-bundle.min.css',
        'integrity' => 'sha384-+eoVPirEHy8XSrf7sRozx+2OTKCWm1qfVFWnQ7qiXW6vAb+GUXRw4gq7sU+hq6HG',
    ],
    'swiper-js' => [
        'type' => 'js',
        'url' => 'https://cdn.jsdelivr.net/npm/swiper@12.2.0/swiper-bundle.min.js',
        'integrity' => 'sha384-TmUUNA9gRm9TspAqMh20CdxlcwkNFW3UyIOibSljonhpJ1UfGenJDyQvO/EbWwpW',
    ],
    'remixicon3' => [
        'type' => 'css',
        'url' => 'https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css',
        'integrity' => 'sha384-2+8OcleUOxnP/2cYXK9FBoMe12ojS0iPrrJy9Um4ICFk2AXl8iODUaIoUKI6TmGj',
    ],
    'remixicon4' => [
        'type' => 'css',
        'url' => 'https://cdn.jsdelivr.net/npm/remixicon@4.1.0/fonts/remixicon.css',
        'integrity' => 'sha384-3IfPN7bUY9t2yZyfTCGYPxkgBPMK8qRk4VZqiW2ViOlKVGxkPJf22+zllRYbDrVj',
    ],
    'fontawesome5' => [
        'type' => 'css',
        'url' => 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css',
        'integrity' => 'sha384-DyZ88mC6Up2uqS4h/KRgHuoeGwBcD4Ng9SiP4dIRy0EXTlnuz47vAwmeGwVChigm',
    ],
    'fontawesome6' => [
        'type' => 'css',
        'url' => 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
        'integrity' => 'sha384-iw3OoTErCYJJB9mCa8LNS2hbsQ7M3C0EpIsO/H5+EGAkPGc6rk+V8i04oW/K5xq0',
    ],
];
