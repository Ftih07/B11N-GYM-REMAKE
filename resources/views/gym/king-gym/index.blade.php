<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title>K1NG Gym Purwokerto - Fitness Center Terbaik di Ledug & Kembaran</title>

    <meta name="description"
        content="K1NG Gym Purwokerto berlokasi di Ledug, Kembaran. Gym luas dengan fasilitas lengkap, free personal trainer, parkir gratis, dan harga mahasiswa mulai Rp 10rb.">
    <meta name="keywords"
        content="k1ng gym, gym ledug, fitness center kembaran, gym dekat ump, gym purwokerto, fitness murah purwokerto, member gym harian">
    <meta name="author" content="K1NG Gym Management">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- GEO TAGS --}}
    <meta name="geo.region" content="ID-JT" />
    <meta name="geo.placename" content="Purwokerto" />
    <meta name="geo.position" content="-7.4360;109.2650" />
    <meta name="ICBM" content="-7.4360, 109.2650" />

    {{-- OPEN GRAPH --}}
    <meta property="og:type" content="business.business">
    <meta property="og:title" content="K1NG Gym Purwokerto - Empower The King On You">
    <meta property="og:description"
        content="Pusat kebugaran di Ledug dengan alat lengkap, suasana nyaman, dan harga terjangkau. Gabung sekarang!">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('assets/king-gym/hero.jpg') }}">
    <meta property="og:site_name" content="K1NG Gym">

    {{-- Favicon --}}
    <link rel="icon" type="image/png" href="@yield('favicon', asset('assets/Logo/last.png'))">

    {{-- 1. BOOTSTRAP CSS (Load First) --}}
    <x-cdn name="bootstrap-css" />

    {{-- 2. OTHER LIBRARIES --}}
    <x-cdn name="remixicon4" />
    <x-cdn name="swiper-css" />
    <link
        href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <x-cdn name="fontawesome5" />

    {{-- 3. TAILWIND CSS CDN & CONFIG --}}


    <style>
        /* 1. Paksa Muncul Pas Hover (Desktop) */
        @media (min-width: 768px) {
            .dropdown:hover .dropdown-menu {
                display: block;
                animation: slideUp 0.2s ease-out forwards;
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* 2. Styling Container Dropdown (BIAR DARK & RAPI) */
        .custom-dropdown-menu {
            border: none;
            border-top: 4px solid #f0761f;
            /* Merah di atas */
            background-color: #0a0a0a;
            /* HITAM (Brand Black) biar nyatu sama navbar */
            border-radius: 0 0 8px 8px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5);
            /* Shadow lebih gelap */
            padding: 8px 0;
            min-width: 220px;
            /* Sedikit lebih lebar */

            display: none;
            position: absolute;
            /* KUNCI POSISI: */
            top: 100%;
            /* Muncul pas di bawah container parent */
            left: 0;
            margin-top: 0;
            z-index: 9999;
        }

        /* 3. Styling Item (Link) */
        .custom-dropdown-item {
            display: block;
            padding: 12px 20px;
            font-family: "Poppins", sans-serif;
            font-size: 0.9rem;
            color: #d1d5db;
            /* Abu-abu terang (Gray-300) */
            border-bottom: 1px solid #1f2937;
            /* Garis pemisah tipis gelap */
            transition: all 0.2s;
            background-color: transparent;
            /* Pastikan transparan */
        }

        /* Hover Effect per Item */
        .custom-dropdown-item:hover {
            background-color: #171717;
            /* Sedikit lebih terang pas dihover */
            color: #f0761f;
            /* Teks jadi merah */
            text-decoration: none;
            padding-left: 24px;
            /* Geser dikit biar dinamis */
        }

        .custom-dropdown-item:last-child {
            border-bottom: none;
        }

        /* Hilangkan panah bawaan Bootstrap */
        .dropdown-toggle::after {
            display: none !important;
        }
    </style>

    {{-- SCRIPTS --}}
    <x-cdn name="bootstrap-js" />

    <x-tailwind page="king-gym" />
</head>


<body>

    @include('components.global-loader')

    {{-- CUSTOM NAVBAR --}}
    <nav
        class="fixed top-0 left-0 w-full z-50 bg-white/95 text-gray-800 dark:text-white dark:bg-brand-black/95 backdrop-blur-md border-b border-gray-200 dark:border-gray-800 shadow-sm transition-all duration-300 h-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full">
            <div class="flex items-center justify-between h-full">

                {{-- LOGO --}}
                <div class="flex-shrink-0 flex items-center">
                    <a href="{{ route('home') }}" class="flex items-center gap-3">
                        <img class="h-10 w-auto object-contain" src="{{ asset('assets/Logo/empire.png') }}"
                            alt="B1NG Empire Logo">
                        <span
                            class="font-heading font-bold text-xl uppercase tracking-wider sm:block text-gray-900 dark:text-white">B1NG
                            Empire</span>
                    </a>
                </div>

                {{-- DESKTOP MENU --}}
                <div class="hidden md:flex flex-1 justify-center ml-10">
                    <div class="flex items-center space-x-6">
                        @foreach ($navMenus as $menu)
                            <div class="dropdown relative h-20 flex items-center group">
                                <a href="{{ route($menu['route']) }}"
                                    class="dropdown-toggle font-heading uppercase text-sm tracking-widest hover:text-brand-red transition-colors py-2 flex items-center gap-1 {{ Route::currentRouteName() === $menu['route'] ? 'text-brand-red font-bold' : 'text-gray-800 dark:text-white' }}"
                                    @if (!empty($menu['submenu'])) role="button" @endif>
                                    {{ $menu['label'] }}
                                    @if (!empty($menu['submenu']))
                                        <i
                                            class="fas fa-chevron-down text-[10px] opacity-50 group-hover:opacity-100 transition-opacity ml-1"></i>
                                    @endif
                                </a>

                                @if (!empty($menu['submenu']))
                                    <ul class="dropdown-menu custom-dropdown-menu">
                                        @foreach ($menu['submenu'] as $sub)
                                            <li>
                                                <a class="custom-dropdown-item" href="{{ $sub['url'] }}">
                                                    {{ $sub['label'] }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- BAGIAN KANAN: LOGIN / PROFILE --}}
                <div class="hidden md:flex items-center gap-4 ml-4">
                    @guest
                        <a href="{{ route('login') }}"
                            class="px-5 py-2 border border-brand-red text-brand-red hover:bg-brand-red hover:text-white rounded font-heading font-bold uppercase tracking-widest text-xs transition">
                            Login
                        </a>
                    @else
                        <div class="dropdown relative h-20 flex items-center group">
                            <a href="#" class="dropdown-toggle flex items-center gap-3 focus:outline-none py-2"
                                role="button">
                                <div class="text-right hidden xl:block">
                                    <p class="text-sm font-bold font-heading uppercase text-gray-800 dark:text-white">
                                        {{ Auth::user()->name }}</p>
                                </div>
                                <img class="h-9 w-9 rounded border border-gray-300 dark:border-gray-600 object-cover"
                                    src="{{ Auth::user()->profile_picture ?? 'https://ui-avatars.com/api/?name=' . urlencode(Auth::user()->name) . '&background=DC2626&color=fff' }}"
                                    alt="Profile Picture">
                                <i
                                    class="fas fa-chevron-down text-[10px] opacity-50 group-hover:opacity-100 transition-opacity ml-1 text-gray-500"></i>
                            </a>

                            <ul class="dropdown-menu custom-dropdown-menu custom-dropdown-menu-right">
                                <li>
                                    <a class="custom-dropdown-item" href="{{ route('dashboard') }}">
                                        <i class="fas fa-chart-line mr-2"></i> Dashboard
                                    </a>
                                </li>
                                <li>
                                    <a class="custom-dropdown-item" href="{{ route('attendance') }}">
                                        <i class="fas fa-qrcode mr-2"></i> Riwayat Absensi
                                    </a>
                                </li>
                                <li>
                                    <a class="custom-dropdown-item" href="{{ route('profile') }}">
                                        <i class="fas fa-user-cog mr-2"></i> Edit Profil
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider border-t border-gray-200 dark:border-gray-700 my-1">
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                            class="custom-dropdown-item w-full text-left text-red-500 font-bold">
                                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @endguest
                </div>

                {{-- MOBILE MENU BUTTON --}}
                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-btn"
                        class="relative w-10 h-10 flex items-center justify-center text-gray-800 dark:text-white hover:text-brand-red focus:outline-none"
                        aria-label="Toggle Menu">
                        <i id="nav-icon-bars"
                            class="fas fa-bars text-2xl transition-all duration-300 transform scale-100 opacity-100 absolute"></i>
                        <i id="nav-icon-times"
                            class="fas fa-times text-2xl transition-all duration-300 transform scale-0 opacity-0 absolute"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- MOBILE MENU --}}
        <div id="mobile-menu"
            class="hidden md:hidden bg-black dark:bg-brand-gray border-t border-gray-200 dark:border-gray-700 absolute w-full left-0 shadow-lg h-[calc(100vh-80px)] overflow-y-auto pb-20">
            <div class="px-4 pt-6 pb-2">
                @guest
                    <a href="{{ route('login') }}"
                        class="block w-full text-center bg-brand-red text-white font-heading font-bold py-3 rounded mb-4 uppercase tracking-widest shadow-md">
                        Login Member
                    </a>
                @else
                    <div
                        class="flex items-center gap-3 p-4 bg-gray-50 dark:bg-black/30 rounded-lg mb-4 border border-gray-200 dark:border-gray-600">
                        <img class="h-12 w-12 rounded object-cover"
                            src="{{ Auth::user()->profile_picture ?? 'https://ui-avatars.com/api/?name=' . urlencode(Auth::user()->name) . '&background=DC2626&color=fff' }}"
                            alt="Profile Picture">
                        <div>
                            <div class="text-sm font-bold font-heading uppercase text-gray-800 dark:text-white">
                                {{ Auth::user()->name }}</div>
                            <div class="text-xs text-brand-red font-bold uppercase tracking-wide">Member Area</div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 mb-6">
                        <a href="{{ route('dashboard') }}"
                            class="text-center py-3 bg-black dark:bg-brand-black text-gray-600 dark:text-gray-300 rounded border border-gray-200 dark:border-gray-600 text-xs font-bold uppercase shadow-sm hover:border-brand-red hover:text-brand-red transition">
                            Dashboard
                        </a>
                        <a href="{{ route('attendance') }}"
                            class="text-center py-3 bg-black dark:bg-brand-black text-gray-600 dark:text-gray-300 rounded border border-gray-200 dark:border-gray-600 text-xs font-bold uppercase shadow-sm hover:border-brand-red hover:text-brand-red transition">
                            Riwayat Absensi
                        </a>
                    </div>
                    <div class="border-b border-gray-100 dark:border-gray-700 mb-2"></div>
                @endguest
            </div>

            <div class="px-4 space-y-1">
                @foreach ($navMenus as $index => $menu)
                    <div class="border-b border-gray-100 dark:border-gray-700 last:border-0">
                        @if (empty($menu['submenu']))
                            <a href="{{ route($menu['route']) }}"
                                class="block px-3 py-4 text-base font-heading uppercase tracking-widest {{ Route::currentRouteName() === $menu['route'] ? 'text-brand-red font-bold' : 'text-gray-800 dark:text-white' }}">
                                {{ $menu['label'] }}
                            </a>
                        @else
                            <button onclick="toggleMobileSubmenu('submenu-{{ $index }}')"
                                class="w-full flex justify-between items-center px-3 py-4 text-base font-heading uppercase tracking-widest text-gray-800 dark:text-white hover:text-brand-red focus:outline-none">
                                <span>{{ $menu['label'] }}</span>
                                <i id="icon-submenu-{{ $index }}"
                                    class="fas fa-chevron-down text-xs transition-transform duration-300"></i>
                            </button>
                            <div id="submenu-{{ $index }}"
                                class="hidden bg-gray-50 dark:bg-black/20 pl-6 pr-3 py-2 space-y-2 mb-2">
                                @foreach ($menu['submenu'] as $sub)
                                    <a href="{{ $sub['url'] }}"
                                        class="block py-2 text-sm font-sans text-gray-600 dark:text-gray-300 hover:text-brand-red">
                                        <i class="fas fa-angle-right mr-2 text-brand-red text-xs"></i>
                                        {{ $sub['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach

                @auth
                    <form method="POST" action="{{ route('logout') }}" class="pt-6 pb-4">
                        @csrf
                        <button type="submit"
                            class="block w-full text-center px-3 py-3 rounded border border-red-200 dark:border-red-900/50 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 font-bold uppercase text-sm transition">
                            Logout
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>

    {{-- HERO --}}
    <section id="header">
        <header class="header">
            <div class="relative flex items-center justify-center h-screen bg-black text-white"
                style="background-image: linear-gradient(to right, rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.9)), url('assets/king-gym/hero.jpg'); background-size: cover; background-position: center center; background-repeat: no-repeat;">
                <div class="header__content_hero relative text-center px-4 sm:px-8 md:px-12 lg:px-16">
                    <h1 class="text-4xl sm:text-6xl md:text-6xl lg:text-7xl font-extrabold">
                        <span class="text-yellow-600">K1NG GYM</span><br>
                        PURWOKERTO
                    </h1>
                    <p class="mt-2 text-lg md:text-xl font-base">Empower The King On You | GIVE UP OR GET UP</p>
                    <div class="header__btn">
                        <a href="#membership">
                            <button class="btn btn__primary mt-3">GET STARTED</button>
                        </a>
                    </div>
                </div>
            </div>
        </header>
    </section>

    {{-- ABOUT US --}}
    <section class="max-w-[1200px] mx-auto px-4 sm:px-8 md:px-12 lg:px-16 py-20" id="about">
        <div class="about__header text-center">
            <h2
                class="section__header text-4xl sm:text-4xl md:text-4xl lg:text-5xl font-header text-text-dark font-semibold mb-8">
                Tentang Kami</h2>
            <p class="section__description mx-auto text-center text-base sm:text-base md:text-base">
                Selamat datang di K1NG Gym Purwokerto, pusat kebugaran populer di Ledug, Kec. Kembaran. Kami menawarkan
                keanggotaan harian, mingguan, dan bulanan dengan harga terjangkau. Fasilitas kami meliputi peralatan gym
                lengkap, loker yang aman, free personal trainer, dan free parkir. K1NG Gym bukan hanya tempat
                berolahraga, tapi juga ruang untuk membangun komunitas hidup sehat yang menyenangkan.
            </p>
        </div>
        <div class="about__grid">
            @foreach ($about as $item)
                <div class="about__card">
                    <h4 class="uppercase">{{ $item->title }}</h4>
                    <p>{{ $item->description }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- FACILITY --}}
    <section class="max-w-[1200px] mx-auto px-4 py-20" id="facilities">
        <div class="about__header text-center">
            <h2
                class="section__header text-4xl sm:text-4xl md:text-4xl lg:text-5xl font-header text-text-dark font-semibold mb-8">
                Fasilitas Kami</h2>
        </div>
        <div class="container mx-auto px-0 md:px-4 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
                @foreach ($facilities as $facility)
                    <div
                        class="about__card bg-white border border-gray-200 rounded-lg p-6 shadow-md hover:shadow-lg transition-shadow duration-300">
                        <div class="flex items-center justify-center text-white rounded-full mx-auto -mb-16">
                            <img src="{{ asset('storage/' . $facility->image) }}" alt="{{ $facility->title }}"
                                class="object-cover w-28 h-28" loading="lazy" decoding="async" />
                        </div>
                        <h4 class="text-center text-yellow-600 mb-2 uppercase">{{ $facility->title }}</h4>
                        <p class="text-gray-600 text-sm text-center">
                            {{ $facility->description }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- TRAINING PROGRAM --}}
    <section class="py-8" id="training">
        @foreach ($groupedTrainingPrograms as $categoryId => $trainingPrograms)
            @php
                $categoryTitle = $categories[$categoryId]->title ?? 'Unknown Category';
            @endphp
            <div class="category-group">
                <div class="text-center">
                    <h3 class="text-2xl font-semibold text-white bg-black pt-8 pb-8">{{ $categoryTitle }}</h3>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-0">
                    @foreach ($trainingPrograms as $trainingprogram)
                        <div class="session__card bg-cover bg-center p-6 relative h-[30rem]"
                            style="background-image: linear-gradient(to top, rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.8)), url('{{ asset('storage/' . $trainingprogram->image) }}');">
                            <h4 class="text-xl font-bold text-white uppercase">{{ $trainingprogram->title }}</h4>
                            <p class="text-white mt-4">
                                {{ \Illuminate\Support\Str::words(strip_tags($trainingprogram->description), 15, '...') }}
                            </p>
                            <button class="btn btn__secondary" data-bs-toggle="modal"
                                data-bs-target="#modal-{{ $trainingprogram->id }}">
                                READ MORE <i class="ri-arrow-right-line"></i>
                            </button>
                        </div>

                        <div class="modal fade" id="modal-{{ $trainingprogram->id }}" tabindex="-1"
                            aria-labelledby="modalLabel-{{ $trainingprogram->id }}" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content rounded-lg shadow-lg">
                                    <div class="modal-header bg-gray-100 p-4 rounded-t-lg">
                                        <h5 class="modal-title text-xl font-semibold"
                                            id="modalLabel-{{ $trainingprogram->id }}">{{ $trainingprogram->title }}
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body p-6">
                                        {!! clean($trainingprogram->description) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>

    {{-- GYM EQUIPMENT --}}
    <section class="py-20 bg-white text-gray-900" id="equipments">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl md:text-5xl font-bold uppercase tracking-tighter mb-2 font-['Oswald']">
                    Gym Equipments
                    <span class="text-orange-500">& Tutorials</span>
                </h2>
                <div class="w-24 h-1.5 bg-orange-500 mx-auto mt-4"></div>
                <p class="text-gray-600 mt-6 max-w-2xl mx-auto font-light text-lg">
                    Kenali alat-alat kami dan pelajari cara penggunaannya yang benar demi hasil maksimal.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
                @foreach ($featuredEquipments as $item)
                    @php
                        $thumbnail = $item->gallery->first()
                            ? asset('storage/' . $item->gallery->first()->file_path)
                            : 'https://placehold.co/600x400?text=No+Image';
                    @endphp
                    <div
                        class="group bg-white border border-gray-200 hover:border-gray-400 transition-all duration-300 relative shadow-sm hover:shadow-xl">
                        <div class="relative h-64 overflow-hidden bg-gray-100">
                            <img src="{{ $thumbnail }}" alt="{{ $item->name }}"
                                class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500 grayscale group-hover:grayscale-0"
                                loading="lazy" decoding="async">
                            <div
                                class="absolute top-0 left-0 bg-orange-500 text-white text-xs font-bold px-3 py-1 uppercase tracking-widest font-['Oswald']">
                                {{ $item->category }}
                            </div>
                            <div
                                class="absolute inset-0 bg-black bg-opacity-30 opacity-0 group-hover:opacity-100 transition duration-300 flex items-center justify-center backdrop-blur-[2px]">
                                <a href="{{ route('gym.equipments.show', $item->slug) }}"
                                    class="bg-orange-500 hover:bg-orange-600 text-white px-6 py-3 font-bold uppercase tracking-wide transform translate-y-4 group-hover:translate-y-0 transition duration-300 shadow-lg flex items-center gap-2 rounded-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z" />
                                    </svg>
                                    Watch Tutorial
                                </a>
                            </div>
                        </div>
                        <div class="p-6">
                            <h3
                                class="text-2xl font-bold text-gray-900 mb-2 uppercase font-['Oswald'] group-hover:text-orange-500 transition-colors">
                                {{ $item->name }}
                            </h3>
                            <div class="w-10 h-1 bg-gray-200 mb-3 group-hover:bg-orange-500 transition-colors"></div>
                            <p class="text-gray-500 text-sm line-clamp-2 leading-relaxed">
                                {{ $item->description }}
                            </p>
                        </div>
                        <div
                            class="h-1 w-0 group-hover:w-full bg-orange-500 transition-all duration-500 absolute bottom-0 left-0">
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="text-center">
                <a href="{{ route('gym.equipments.index') }}"
                    class="inline-block border-2 border-black text-black px-10 py-3 font-bold uppercase tracking-widest font-['Oswald'] text-lg hover:bg-black hover:!text-white transition duration-300">
                    View All Equipments
                </a>
            </div>
        </div>
    </section>

    {{-- TRAINERS --}}
    <section class="trainer__container max-w-[1200px] mx-auto px-4 sm:px-8 md:px-12 lg:px-16 py-20" id="trainer">
        <h2
            class="section__header text-2xl sm:text-3xl md:text-3xl lg:text-3xl font-semibold font-header text-text-dark text-center">
            MEET OUR TRAINERS</h2>
        <div class="trainer__grid grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 mt-8">
            @foreach ($trainer as $t)
                <div
                    class="trainer__card text-center border border-gray-200 rounded-lg p-6 shadow-md hover:shadow-lg transition duration-300">
                    <img src="{{ asset('storage/' . $t->image) }}" alt="{{ $t->name }}"
                        class="h-50 w-full object-cover mb-4 rounded-md" loading="lazy" decoding="async" />
                    <h4 class="text-lg sm:text-xl md:text-2xl font-semibold">{{ $t->name }}</h4>
                    <p class="text-sm sm:text-base md:text-lg text-gray-600">{{ $t->description }}</p>
                    <div class="trainer__socials flex justify-center mt-4 gap-4">
                        <a href="{{ $t->urls['facebook'] ?? '#' }}"><i class="ri-facebook-fill"></i></a>
                        <a href="{{ $t->urls['whatsapp'] ?? '#' }}"><i class="ri-whatsapp-fill"></i></a>
                        <a href="{{ $t->urls['instagram'] ?? '#' }}"><i class="ri-instagram-fill"></i></a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- MEMBERSHIP --}}
    <section class="membership"
        style="background-image: linear-gradient(to top, rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.9)), url('assets/king-gym/membership-hero.jpg'); background-size: cover; background-position: center center; background-repeat: no-repeat;"
        id="membership">
        <div class="membership__container max-w-[1200px] mx-auto px-4 py-20">
            <h2 class="section__header text-2xl font-semibold font-header text-text-dark text-center">MEMBERSHIP</h2>
            <div class="membership__grid grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- HARIAN --}}
                <div class="membership__card">
                    <h4>Harian</h4>
                    <ul>
                        <li><span><i class="ri-check-line"></i></span>Akses 1 hari penuh di K1NG Gym Purwokerto</li>
                        <li><span><i class="ri-check-line"></i></span>Bebas pakai semua alat gym</li>
                        <li><span><i class="ri-check-line"></i></span>Free konsultasi personal trainer</li>
                        <li><span><i class="ri-close-line"></i></span>Bebas biaya pendaftaran</li>
                        <li><span><i class="ri-close-line"></i></span>Status member resmi B11N & K1NG</li>
                        <li><span><i class="ri-close-line"></i></span>Bonus jadwal kelas gym rutin</li>
                    </ul>
                    <h3><sup>Rp</sup>10.000<span>/hari</span></h3>
                    <a href="{{ config('b1ng.contact.whatsapp_url') }}?text={{ rawurlencode('Halo admin K1NG Gym, saya ingin daftar Membership Harian.') }}" target="_blank" rel="noopener noreferrer"
                        class="btn btn__primary inline-block text-center"><i class="ri-whatsapp-line"></i> Daftar via WhatsApp</a>
                </div>

                {{-- MINGGUAN --}}
                <div class="membership__card">
                    <h4>Mingguan</h4>
                    <ul>
                        <li><span><i class="ri-check-line"></i></span>Akses 7 hari penuh di K1NG Gym Purwokerto</li>
                        <li><span><i class="ri-check-line"></i></span>Bebas pakai semua alat gym</li>
                        <li><span><i class="ri-check-line"></i></span>Free konsultasi personal trainer</li>
                        <li><span><i class="ri-close-line"></i></span>Bisa gonta-ganti cabang B11N/K1NG</li>
                        <li><span><i class="ri-close-line"></i></span>Bebas biaya pendaftaran</li>
                        <li><span><i class="ri-close-line"></i></span>Status member resmi B11N & K1NG</li>
                    </ul>
                    <h3><sup>Rp</sup>35.000<span>/minggu</span></h3>
                    <a href="{{ config('b1ng.contact.whatsapp_url') }}?text={{ rawurlencode('Halo admin K1NG Gym, saya ingin daftar Membership Mingguan.') }}" target="_blank" rel="noopener noreferrer"
                        class="btn btn__primary inline-block text-center"><i class="ri-whatsapp-line"></i> Daftar via WhatsApp</a>
                </div>

                {{-- BULANAN --}}
                <div class="membership__card">
                    <h4>Bulanan</h4>
                    <ul>
                        <li><span><i class="ri-check-line"></i></span>Akses 30 hari penuh di B11N & K1NG Gym</li>
                        <li><span><i class="ri-check-line"></i></span>Bebas pakai semua alat gym</li>
                        <li><span><i class="ri-check-line"></i></span>Free konsultasi personal trainer</li>
                        <li><span><i class="ri-check-line"></i></span>Bisa gonta-ganti cabang B11N/K1NG</li>
                        <li><span><i class="ri-check-line"></i></span>Gratis biaya pendaftaran</li>
                        <li><span><i class="ri-check-line"></i></span>Status member resmi B11N & K1NG</li>
                    </ul>
                    <h3><sup>Rp</sup>90.000<span>/Bulan</span></h3>
                    <a href="{{ config('b1ng.contact.whatsapp_url') }}?text={{ rawurlencode('Halo admin K1NG Gym, saya ingin daftar Membership Bulanan.') }}" target="_blank" rel="noopener noreferrer"
                        class="btn btn__primary inline-block text-center"><i class="ri-whatsapp-line"></i> Daftar via WhatsApp</a>
                </div>

            </div>
        </div>
    </section>

    {{-- STORE --}}
    @if ($store)
        <section class="header mx-auto px-4 py-15 bg-black" id="store"
            style="background-image: url('{{ asset('storage/' . $store->image) }}'); background-size: cover; background-position: center;">
            <div class="header__container max-w-[1200px] mx-auto px-4 py-20">
                <div class="header__content">
                    <h1 class="text-[#dc030a]">{{ $store->title }}</h1>
                    <h2 class="text-white">{{ $store->subheading }}</h2>
                    <p class="text-white">{{ $store->description }}</p>
                    <div class="header__btn">
                        <a href="{{ route('store.biin-king') }}" class="btn btn__primary">VISIT STORE</a>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- TESTIMONIALS --}}
    <section class="client__container max-w-[1200px] mx-auto px-4 py-20" id="testimonials">
        <h2 class="section__header text-2xl font-semibold font-header text-text-dark text-center">OUR TESTIMONIALS</h2>
        <div class="swiper">
            <div class="swiper-wrapper">
                @foreach ($testimonis as $testimoni)
                    <div class="swiper-slide">
                        <div class="client__card">
                            <img src="{{ filter_var($testimoni->image, FILTER_VALIDATE_URL) ? $testimoni->image : asset('storage/' . $testimoni->image) }}"
                                alt="{{ $testimoni->name }}" loading="lazy" decoding="async" />
                            <div><i class="ri-double-quotes-r"></i></div>
                            <p>{{ $testimoni->description }}</p>
                            <h4>{{ $testimoni->name }}</h4>
                            <div class="rating">
                                @php $rating = $testimoni->rating ?? 1; @endphp
                                @for ($i = 1; $i <= 5; $i++)
                                    <i
                                        class="{{ $i <= $rating ? 'fas' : 'far' }} fa-star text-yellow-500 text-base"></i>
                                @endfor
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </section>

    {{-- BLOG --}}
    @section('content')
        <section class="blog" id="blog">
            <div class="blog__container max-w-[1200px] mx-auto px-4 py-20">
                <h2 class="section__header text-2xl font-semibold font-header text-text-dark text-center">BLOGS</h2>
                <div class="blog__grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($blog as $item)
                        <div class="blog__card mt-4 md:mt-0">
                            <a href="{{ route('blogs.show', $item->slug) }}">
                                <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->title }}"
                                    class="h-[300px] w-full object-cover" loading="lazy" decoding="async" />
                                <p class="uppercase text-[10px] tracking-[3px] mb-1 text-white mt-3">
                                    {{ $item->created_at->format('F d, Y') }}</p>
                                <h4 class="text-lg font-medium uppercase">{{ $item->title }}</h4>
                            </a>
                        </div>
                    @endforeach
                </div>

                @if ($blog->count() > 3)
                    <div class="blog__btn mt-8 text-center">
                        <a href="{{ route('blogs.index') }}" class="btn btn__primary">VIEW ALL</a>
                    </div>
                @endif
            </div>
        </section>
    @endsection {{-- Pastikan menutup tag section jika ada logika template --}}

    {{-- MAPS EMBED --}}
    <section class="w-full mx-auto" id="contact">
        <div style="width: 100%; height: 300px;">
            <iframe
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3956.3990886005636!2d109.2682165745483!3d-7.421008173094577!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e655f0048b6a975%3A0x8d16ddcbd80dad18!2sK1NG%20GYM!5e0!3m2!1sid!2sid!4v1735265555471!5m2!1sid!2sid"
                style="border:0; width: 100%; height: 100%" allowfullscreen="" loading="lazy"
                referrerpolicy="no-referrer-when-downgrade" title="Google Maps K1NG Gym"></iframe>
        </div>
    </section>

    {{-- CUSTOM FOOTER --}}
    <footer class="footer">
        <div class="footer__container max-w-[1200px] mx-auto px-4 py-20">
            <div class="footer__col">
                <div class="footer__logo">
                    <a href="#">
                        <img src="{{ asset('assets/Logo/last.png') }}" alt="K1NG Gym Logo" loading="lazy" />
                    </a>
                </div>
                <p>Selamat datang di K1NG Gym Purwokerto, pusat kebugaran populer di Kaliputih, Kec. Purwokerto Tim.</p>
                <ul class="footer__links">
                    <li>
                        <a href="https://maps.app.goo.gl/a6hw3JmqBBEuBzt89" target="_blank"
                            rel="noopener noreferrer">
                            <span><i class="ri-map-pin-2-fill"></i></span>
                            Jl. Martadireja 1, Purwokerto Wetan, Purwokerto, Kec. Purwokerto Tim., Kab. Banyumas
                        </a>
                    </li>
                    <li>
                        <a href="{{ config('b1ng.contact.whatsapp_url') }}" target="_blank" rel="noopener noreferrer">
                            <span><i class="ri-phone-fill"></i></span>
                            {{ config('b1ng.contact.phone') }}
                        </a>
                    </li>
                    <li>
                        <a href="mailto:sobiin77@gmail.com" target="_blank" rel="noopener noreferrer">
                            <span><i class="ri-mail-fill"></i></span>
                            sobiin77@gmail.com
                        </a>
                    </li>
                </ul>
            </div>

            <div class="footer__col">
                <h4 class="">GALLERY</h4>
                <div class="gallery__grid mt-7 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($gallery as $item)
                        <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->title }}"
                            class="gallery-thumbnail" data-bs-toggle="modal" data-bs-target="#galleryModal"
                            data-title="{{ $item->title }}" data-src="{{ asset('storage/' . $item->image) }}"
                            loading="lazy" decoding="async" />
                    @endforeach
                </div>
            </div>

            <div class="modal fade" id="galleryModal" tabindex="-1" aria-labelledby="galleryModalLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <span class="text-danger">K1NG GYM </span>GALLERY
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <div class="modal-body text-center">
                            <img id="modalImage" src="" alt="" class="img-fluid mb-3" />
                            <h5 id="modalTitle" class="text-center font-bold text-lg"></h5>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-secondary prev-image">Previous</button>
                            <button type="button" class="btn btn-secondary next-image">Next</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer_contact text-white">
                <h4 class="text-yellow-600 text-lg font-bold mb-4">HUBUNGI KAMI</h4>

                <div class="border-b border-dotted border-gray-400 pb-3 mb-3 group">
                    <a href="https://www.threads.net/@biin_gym?xmt=AQGzKh5EYkbE4G7JIjSwlirbjIADsXrxWWU6UuUKi1XKhFU"
                        class="flex items-center gap-3 text-white group-hover:text-yellow-600 transition-all"
                        target="_blank" rel="noopener noreferrer">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor"
                            class="bi bi-threads group-hover:text-yellow-600" viewBox="0 0 16 16">
                            <path
                                d="M6.321 6.016c-.27-.18-1.166-.802-1.166-.802.756-1.081 1.753-1.502 3.132-1.502.975 0 1.803.327 2.394.948s.928 1.509 1.005 2.644q.492.207.905.484c1.109.745 1.719 1.86 1.719 3.137 0 2.716-2.226 5.075-6.256 5.075C4.594 16 1 13.987 1 7.994 1 2.034 4.482 0 8.044 0 9.69 0 13.55.243 15 5.036l-1.36.353C12.516 1.974 10.163 1.43 8.006 1.43c-3.565 0-5.582 2.171-5.582 6.79 0 4.143 2.254 6.343 5.63 6.343 2.777 0 4.847-1.443 4.847-3.556 0-1.438-1.208-2.127-1.27-2.127-.236 1.234-.868 3.31-3.644 3.31-1.618 0-3.013-1.118-3.013-2.582 0-2.09 1.984-2.847 3.55-2.847.586 0 1.294.04 1.663.114 0-.637-.54-1.728-1.9-1.728-1.25 0-1.566.405-1.967.868ZM8.716 8.19c-2.04 0-2.304.87-2.304 1.416 0 .878 1.043 1.168 1.6 1.168 1.02 0 2.067-.282 2.232-2.423a6.2 6.2 0 0 0-1.528-.161" />
                        </svg>
                        <h5 class="font-semibold text-xl group-hover:text-yellow-600 transition-all">Threads</h5>
                    </a>
                    <p class="text-gray-400 text-sm tracking-wide uppercase mt-2">B11N_GYM</p>
                </div>

                <div class="border-b border-dotted border-gray-400 pb-3 mb-3 group">
                    <a href="https://www.instagram.com/biin_gym/"
                        class="flex items-center gap-3 text-white group-hover:text-yellow-600 transition-all"
                        target="_blank" rel="noopener noreferrer">
                        <i class="fab fa-instagram text-xl group-hover:text-yellow-600"></i>
                        <h5 class="font-semibold text-xl group-hover:text-yellow-600 transition-all">Instagram</h5>
                    </a>
                    <p class="text-gray-400 text-sm tracking-wide uppercase mt-2">BIIN_GYM</p>
                </div>

                <div class="border-b border-dotted border-gray-400 pb-3 mb-3 group">
                    <a href="{{ config('b1ng.contact.whatsapp_url') }}"
                        class="flex items-center gap-3 text-white group-hover:text-yellow-600 transition-all"
                        target="_blank" rel="noopener noreferrer">
                        <i class="fab fa-whatsapp text-xl group-hover:text-yellow-600"></i>
                        <h5 class="font-semibold text-xl group-hover:text-yellow-600 transition-all">Whatsapp</h5>
                    </a>
                    <p class="text-gray-400 text-sm tracking-wide mt-2">{{ config('b1ng.contact.phone') }}</p>
                </div>

                <div class="border-b border-dotted border-gray-400 pb-3 mb-3 group">
                    <a href="mailto:sobiin77@gmail.com"
                        class="flex items-center gap-3 text-white group-hover:text-yellow-600 transition-all"
                        target="_blank" rel="noopener noreferrer">
                        <i class="fas fa-envelope text-xl group-hover:text-yellow-600"></i>
                        <h5 class="font-semibold text-xl group-hover:text-yellow-600 transition-all">Email</h5>
                    </a>
                    <p class="text-gray-400 text-sm tracking-wide mt-2">SOBIIN77@GMAIL.COM</p>
                </div>
            </div>
        </div>
        <hr class="border-t border-white">
        <div class="footer__bar">
            &copy; {{ date('Y') }} K1NG Gym. All rights reserved. Part of
            <a href="{{ route('home') }}"
                class="text-secondary hover:text-white transition-colors duration-300 font-semibold">B1NG Empire</a>.
        </div>
    </footer>

    {{-- SCRIPTS --}}
    <x-cdn name="swiper-js" defer />

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // --- Navbar Mobile Toggle ---
            const btn = document.getElementById('mobile-menu-btn');
            const menu = document.getElementById('mobile-menu');
            const iconBars = document.getElementById('nav-icon-bars');
            const iconTimes = document.getElementById('nav-icon-times');

            if (btn && menu) {
                btn.addEventListener('click', () => {
                    const isHidden = menu.classList.toggle('hidden');
                    if (isHidden) {
                        iconBars.classList.replace('scale-0', 'scale-100');
                        iconBars.classList.replace('opacity-0', 'opacity-100');
                        iconTimes.classList.replace('scale-100', 'scale-0');
                        iconTimes.classList.replace('opacity-100', 'opacity-0');
                    } else {
                        iconBars.classList.replace('scale-100', 'scale-0');
                        iconBars.classList.replace('opacity-100', 'opacity-0');
                        iconTimes.classList.replace('scale-0', 'scale-100');
                        iconTimes.classList.replace('opacity-0', 'opacity-100');
                    }
                });
            }

            // --- Auto Close Mobile Menu ---
            const mobileLinks = document.querySelectorAll('#mobile-menu a');
            mobileLinks.forEach(link => {
                link.addEventListener('click', () => {
                    if (!menu.classList.contains('hidden')) {
                        menu.classList.add('hidden');
                        iconBars.classList.replace('scale-0', 'scale-100');
                        iconBars.classList.replace('opacity-0', 'opacity-100');
                        iconTimes.classList.replace('scale-100', 'scale-0');
                        iconTimes.classList.replace('opacity-100', 'opacity-0');
                    }
                });
            });

            // --- Smooth Scroll & Active Nav ---
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetId = this.getAttribute('href');
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        window.scrollTo({
                            top: targetElement.offsetTop - 70,
                            behavior: 'smooth',
                        });
                    }
                });
            });

            const sections = document.querySelectorAll('section');
            const navItems = document.querySelectorAll('.nav-item');

            function handleScroll() {
                let activeFound = false;
                sections.forEach(section => {
                    const rect = section.getBoundingClientRect();
                    if (rect.top <= 100 && rect.bottom >= 100 && !activeFound) {
                        activeFound = true;
                        const id = section.getAttribute('id');
                        navItems.forEach(item => {
                            item.classList.toggle('active', item.querySelector('a').getAttribute(
                                'href') === `#${id}`);
                        });
                    }
                });

                if (!activeFound) {
                    navItems.forEach(item => item.classList.remove('active'));
                }
            }

            window.addEventListener('scroll', handleScroll);
            handleScroll();

            // --- Swiper Init ---
            const swiper = new Swiper('.swiper', {
                loop: true,
                autoplay: {
                    delay: 3000,
                    disableOnInteraction: false
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                    dynamicBullets: true,
                    dynamicMainBullets: 5,
                },
            });

            // --- Gallery Modal Logic ---
            const thumbnails = document.querySelectorAll('.gallery-thumbnail');
            const modalImage = document.getElementById('modalImage');
            const modalTitle = document.getElementById('modalTitle');
            let currentIndex = 0;

            const galleryData = Array.from(thumbnails).map((t, index) => ({
                src: t.getAttribute('data-src'),
                title: t.getAttribute('data-title'),
                index: index,
            }));

            thumbnails.forEach((t, index) => {
                t.addEventListener('click', () => {
                    currentIndex = index;
                    updateModal();
                });
            });

            function updateModal() {
                const {
                    src,
                    title
                } = galleryData[currentIndex];
                modalImage.src = src;
                modalTitle.textContent = title;
            }

            document.querySelector('.prev-image')?.addEventListener('click', () => {
                currentIndex = (currentIndex - 1 + galleryData.length) % galleryData.length;
                updateModal();
            });

            document.querySelector('.next-image')?.addEventListener('click', () => {
                currentIndex = (currentIndex + 1) % galleryData.length;
                updateModal();
            });

            // --- Main Nav Toggle ---
            const trigger = document.querySelector("menu > .trigger");
            if (trigger) {
                trigger.addEventListener('click', (e) => {
                    e.currentTarget.parentElement.classList.toggle("open");
                });
            }
        });

        // --- Mobile Submenu Accordion ---
        function toggleMobileSubmenu(id) {
            const submenu = document.getElementById(id);
            const icon = document.getElementById('icon-' + id);
            if (submenu.classList.contains('hidden')) {
                submenu.classList.remove('hidden');
                icon.classList.add('rotate-180');
            } else {
                submenu.classList.add('hidden');
                icon.classList.remove('rotate-180');
            }
        }

    </script>
</body>

</html>
