<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $sectionTitle = trim((string) View::getSection('title'));
    @endphp
    <title>{{ $sectionTitle !== '' ? $sectionTitle . ' | ' . config('app.name') : config('app.name') . ' - Sistem Peminjaman Alat' }}</title>
    @include('partials.branding-head')

    {{-- Tema gelap sebagai default, pilihan pengguna disimpan di browser --}}
    <script>
        (function () {
            var theme = localStorage.getItem('rentify-theme');
            if (!theme) {
                try {
                    theme = localStorage.getItem('alton-theme');
                    if (theme) localStorage.setItem('rentify-theme', theme);
                } catch (e) {}
            }
            theme = theme || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>

    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">
    <link href="{{ asset('assets/libs/datatables.net-bs5/css/dataTables.bootstrap5.min.css') }}" rel="stylesheet"
        type="text/css" />

    <link rel="stylesheet" href="{{ asset('assets/css/app.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/rentify-theme.css') }}">
    @livewireStyles
    @stack('styles')
</head>

@php
    $authUser = Auth::user();
    $role = $authUser->role;
    $isAdmin = $role === 'admin';
@endphp

@inject('notificationService', 'App\Services\NotificationService')
@php
    $notifications = $notificationService->forUser($authUser);
@endphp

<body data-menu-color="light" data-sidebar="default">

    <div id="app-layout">

        {{-- Tombol buka/tutup sidebar (menempel di blok sidebar, tetap terlihat saat sidebar tertutup) --}}
        <button class="button-toggle-menu sidebar-toggle" type="button" aria-label="Buka atau tutup menu">
            <span class="material-icons-outlined" aria-hidden="true">menu</span>
        </button>

        {{-- TOPBAR --}}
        <div class="topbar-custom">
            <div class="container-fluid">
                <div class="d-flex justify-content-between">

                    <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">
                        <li class="me-2">
                            <a href="{{ route('dashboard') }}" class="topbar-brand" aria-label="rentify">
                                <img src="{{ asset('assets/images/branding/rentify-logo.svg') }}" alt="rentify"
                                    class="brand-logo brand-logo-light">
                                <img src="{{ asset('assets/images/branding/rentify-logo-dark.svg') }}" alt="rentify"
                                    class="brand-logo brand-logo-dark">
                            </a>
                        </li>
                        <li class="d-none d-lg-block">
                            <h5 class="mb-0">
                                Selamat Datang, {{ $authUser->name }}
                                <span class="badge bg-primary-subtle text-primary ms-1 text-capitalize">{{ $role }}</span>
                            </h5>
                        </li>
                    </ul>

                    <ul class="list-unstyled topnav-menu mb-0 d-flex align-items-center">
                        <li class="dropdown topbar-dropdown me-2">
                            <a class="nav-link notification-toggle" data-bs-toggle="dropdown" href="#" role="button"
                                aria-expanded="false" aria-label="Notifikasi ({{ count($notifications) }})">
                                <span class="material-icons-outlined" aria-hidden="true">notifications</span>
                                @if ($notifications !== [])
                                    <span class="notification-badge">
                                        {{ count($notifications) > 99 ? '99+' : count($notifications) }}
                                    </span>
                                @endif
                            </a>

                            <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                                <h6 class="dropdown-header d-flex align-items-center justify-content-between">
                                    <span>Notifikasi</span>
                                    <span class="badge bg-primary-subtle text-primary">{{ count($notifications) }}</span>
                                </h6>

                                @forelse ($notifications as $notification)
                                    <a href="{{ $notification['url'] }}" class="dropdown-item notification-item">
                                        <span class="material-icons-outlined notification-item-icon"
                                            aria-hidden="true">{{ $notification['icon'] }}</span>
                                        <span class="notification-item-body">
                                            <strong class="d-block">{{ $notification['title'] }}</strong>
                                            <small class="text-muted d-block">{{ $notification['message'] }}</small>
                                        </span>
                                    </a>
                                @empty
                                    <div class="dropdown-item-text text-muted py-3 text-center">
                                        <span class="material-icons-outlined d-block mb-1"
                                            aria-hidden="true">notifications_off</span>
                                        Tidak ada notifikasi.
                                    </div>
                                @endforelse
                            </div>
                        </li>
                        <li class="theme-switch-item d-flex align-items-center me-2">
                            <button type="button" class="theme-toggle" id="themeToggle" x-data
                                x-on:click="$store.theme.toggle()" :aria-label="$store.theme.label"
                                :title="$store.theme.label">
                                <span class="material-icons-outlined" aria-hidden="true"
                                    x-text="$store.theme.icon">light_mode</span>
                            </button>
                        </li>
                        <li class="dropdown notification-list topbar-dropdown">

                            <a class="nav-link dropdown-toggle nav-user me-0" data-bs-toggle="dropdown" href="#"
                                role="button" aria-expanded="false">

                                @if ($authUser->profile_photo)
                                    <img src="{{ asset('storage/' . $authUser->profile_photo) }}" alt="Foto Profil"
                                        class="rounded-circle nav-user-avatar">
                                @else
                                    <span class="rounded-circle nav-user-avatar nav-user-avatar-fallback">
                                        <span class="material-icons-outlined" aria-hidden="true">person_outline</span>
                                    </span>
                                @endif

                                <span class="pro-user-name">{{ $authUser->name }}</span>
                                <span class="material-icons-outlined ms-1" aria-hidden="true">expand_more</span>
                            </a>

                            <div class="dropdown-menu dropdown-menu-end profile-dropdown">
                                <a href="{{ route('profile') }}" class="dropdown-header noti-title text-decoration-none">
                                    <h6 class="text-overflow m-0">Profil Saya</h6>
                                </a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item notify-item">
                                        <span class="material-icons-outlined fs-16 align-middle me-1" aria-hidden="true">logout</span>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </div>

                        </li>
                    </ul>

                </div>
            </div>
        </div>

        {{-- SIDEBAR (menu berbeda untuk tiap role) --}}
        <div class="app-sidebar-menu">
            <div class="h-100" data-simplebar>
                <div id="sidebar-menu">
                    <ul id="side-menu">

                        <li class="menu-title">Menu</li>

                        <li class="{{ request()->routeIs('dashboard') ? 'menuitem-active' : '' }}">
                            <a href="{{ route('dashboard') }}"
                                class="tp-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                <span class="material-icons-outlined" aria-hidden="true">home</span>
                                <span>Dashboard</span>
                            </a>
                        </li>

                        <li class="menu-title">Pages</li>

                        {{-- Master Data: Alat & Kategori (admin) / Data Alat (petugas, peminjam) --}}
                        @if ($isAdmin)
                            @php $masterActive = request()->routeIs('tools.*') || request()->routeIs('categories.*'); @endphp
                            <li class="{{ $masterActive ? 'menuitem-active' : '' }}">
                                <a href="#sidebarMasterData" data-bs-toggle="collapse"
                                    aria-expanded="{{ $masterActive ? 'true' : 'false' }}"
                                    class="{{ $masterActive ? '' : 'collapsed' }}">
                                    <span class="material-icons-outlined" aria-hidden="true">storage</span>
                                    <span>Master Data</span>
                                    <span class="menu-arrow"></span>
                                </a>
                                <div class="collapse {{ $masterActive ? 'show' : '' }}" id="sidebarMasterData">
                                    <ul class="nav-second-level">
                                        <li>
                                            <a href="{{ route('tools.index') }}"
                                                class="tp-link {{ request()->routeIs('tools.*') ? 'active' : '' }}">Data Alat</a>
                                        </li>
                                        <li>
                                            <a href="{{ route('categories.index') }}"
                                                class="tp-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">Kategori Alat</a>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        @else
                            <li class="{{ request()->routeIs('tools.*') ? 'menuitem-active' : '' }}">
                                <a href="{{ route('tools.index') }}"
                                    class="tp-link {{ request()->routeIs('tools.*') ? 'active' : '' }}">
                                    <span class="material-icons-outlined" aria-hidden="true">inventory_2</span>
                                    <span>{{ $role === 'petugas' ? 'Status Alat' : 'Daftar Alat' }}</span>
                                </a>
                            </li>
                        @endif

                        {{-- Transaksi: Peminjaman & Pengembalian --}}
                        @php $trxActive = request()->routeIs('loans.*') || request()->routeIs('returns.*'); @endphp
                        <li class="{{ $trxActive ? 'menuitem-active' : '' }}">
                            <a href="#sidebarTransaksi" data-bs-toggle="collapse"
                                aria-expanded="{{ $trxActive ? 'true' : 'false' }}"
                                class="{{ $trxActive ? '' : 'collapsed' }}">
                                <span class="material-icons-outlined" aria-hidden="true">assignment</span>
                                <span>Transaksi</span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse {{ $trxActive ? 'show' : '' }}" id="sidebarTransaksi">
                                <ul class="nav-second-level">
                                    <li>
                                        <a href="{{ route('loans.index') }}"
                                            class="tp-link {{ request()->routeIs('loans.*') ? 'active' : '' }}">
                                            {{ $role === 'peminjam' ? 'Peminjaman Saya' : 'Data Peminjaman' }}
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('returns.index') }}"
                                            class="tp-link {{ request()->routeIs('returns.*') ? 'active' : '' }}">
                                            {{ $role === 'peminjam' ? 'Pengembalian Saya' : 'Data Pengembalian' }}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>

                        @if ($isAdmin)
                            <li class="{{ request()->routeIs('users.*') ? 'menuitem-active' : '' }}">
                                <a href="{{ route('users.index') }}"
                                    class="tp-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                    <span class="material-icons-outlined" aria-hidden="true">group</span>
                                    <span>Pengguna</span>
                                </a>
                            </li>
                        @endif

                        @if ($role !== 'peminjam')
                            <li class="{{ request()->routeIs('reports.*') ? 'menuitem-active' : '' }}">
                                <a href="{{ route('reports.index') }}"
                                    class="tp-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                                    <span class="material-icons-outlined" aria-hidden="true">print</span>
                                    <span>Laporan</span>
                                </a>
                            </li>
                        @endif

                        @if ($isAdmin)
                            <li class="{{ request()->routeIs('activity-logs') ? 'menuitem-active' : '' }}">
                                <a href="{{ route('activity-logs') }}"
                                    class="tp-link {{ request()->routeIs('activity-logs') ? 'active' : '' }}">
                                    <span class="material-icons-outlined" aria-hidden="true">history</span>
                                    <span>Log Aktivitas</span>
                                </a>
                            </li>
                        @endif

                    </ul>
                </div>
            </div>
        </div>

        {{-- MAIN CONTENT --}}
        <div class="content-page">
            <div class="content">
                <div class="container-fluid">

                    @include('partials.flash')

                    @yield('content')

                </div>
            </div>

            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12 text-center">
                            © {{ date('Y') }} rentify — Pinjam Alat, Lebih Mudah
                        </div>
                    </div>
                </div>
            </footer>
        </div>

    </div>

    {{-- Modal hapus dipakai bersama oleh semua halaman --}}
    @include('partials.delete-modal')

    {{-- Toast pengingat singkat, hanya muncul sekali pada login pertama tiap hari --}}
    @if (session('daily_notifications'))
        @php $dailyNotifications = session('daily_notifications'); @endphp
        <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1095;">
            <div class="toast daily-notification-toast" id="dailyNotificationToast" role="alert"
                aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <span class="material-icons-outlined me-2" aria-hidden="true">notifications</span>
                    <strong class="me-auto">Pengingat Hari Ini</strong>
                    <small>{{ count($dailyNotifications) }} notifikasi</small>
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="toast"
                        aria-label="Tutup"></button>
                </div>
                <div class="toast-body">
                    <ul class="mb-0 ps-3">
                        @foreach (array_slice($dailyNotifications, 0, 3) as $notification)
                            <li>{{ $notification['message'] }}</li>
                        @endforeach
                    </ul>
                    @if (count($dailyNotifications) > 3)
                        <small class="text-muted d-block mt-2">
                            +{{ count($dailyNotifications) - 3 }} notifikasi lainnya, buka ikon lonceng.
                        </small>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/libs/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/libs/datatables.net-bs5/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    <script src="{{ asset('assets/js/peminjaman.js') }}"></script>

    {{-- Alpine.js disediakan oleh Livewire; setup didaftarkan lebih dulu. --}}
    <script src="{{ asset('assets/js/alpine-setup.js') }}"></script>
    @livewireScripts

    @if (session('daily_notifications'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var toastElement = document.getElementById('dailyNotificationToast');
                if (toastElement && window.bootstrap) {
                    new bootstrap.Toast(toastElement, { autohide: true, delay: 9000 }).show();
                }
            });
        </script>
    @endif

    @stack('scripts')

</body>

</html>
