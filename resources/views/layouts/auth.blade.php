<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Login') | {{ config('app.name') }}</title>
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

    <link rel="stylesheet" href="{{ asset('assets/css/app.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/rentify-theme.css') }}">
    @livewireStyles
</head>

<body>

    <button type="button" class="theme-toggle theme-toggle-floating" id="themeToggle" x-data
        x-on:click="$store.theme.toggle()" :aria-label="$store.theme.label" :title="$store.theme.label">
        <span class="material-icons-outlined" aria-hidden="true" x-text="$store.theme.icon">light_mode</span>
    </button>

    @yield('content')

    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/peminjaman.js') }}"></script>

    {{-- Alpine.js disediakan oleh Livewire; setup didaftarkan lebih dulu. --}}
    <script src="{{ asset('assets/js/alpine-setup.js') }}"></script>
    @livewireScripts

</body>

</html>
