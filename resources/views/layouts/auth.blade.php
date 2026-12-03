<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Login') | {{ config('app.name') }}</title>
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}">

    {{-- Tema gelap sebagai default, pilihan pengguna disimpan di browser --}}
    <script>
        (function () {
            var theme = localStorage.getItem('alton-theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="{{ asset('assets/css/app.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/alton-theme.css') }}">
</head>

<body>

    <button type="button" class="theme-toggle theme-toggle-floating" id="themeToggle" aria-label="Ganti tema"
        title="Ganti tema">
        <span class="material-icons-outlined" aria-hidden="true">light_mode</span>
    </button>

    @yield('content')

    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/peminjaman.js') }}"></script>

</body>

</html>
