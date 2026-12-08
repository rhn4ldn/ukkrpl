<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Error 429 | Rentify</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Rentify - Sistem Peminjaman Alat">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    @include('partials.branding-head')
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" id="app-style">
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/css/rentify-theme.css') }}" rel="stylesheet" type="text/css">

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
</head>

<body class="bg-primary-subtle bg-opacity-10">

    <button type="button" class="theme-toggle theme-toggle-floating" id="themeToggle" aria-label="Ganti tema"
        title="Ganti tema">
        <span class="material-icons-outlined" aria-hidden="true">light_mode</span>
    </button>

    <div class="maintenance-pages">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-xl-12 align-self-center">
                    <div class="row">
                        <div class="col-md-5 mx-auto">
                            <div class="card p-3 mb-0">
                                <div class="card-body">

                                    <div class="text-center">

                                        <!-- Logo -->
                                        <div class="mb-4">
                                            <a href="{{ route('dashboard') }}" class="auth-logo">
                                                <img src="{{ asset('assets/images/branding/rentify-logo.svg') }}" alt="rentify"
                                                    class="rentify-error-logo mx-auto">
                                            </a>
                                        </div>


                                        <!-- Error Image -->
                                        <div class="maintenance-img">
                                            <img src="{{ asset('assets/images/svg/429-error.svg') }}" class="img-fluid"
                                                alt="429 Error">
                                        </div>

                                        <div>
                                            <h3 class="mt-5 fw-semibold text-dark text-capitalize">
                                                Terlalu Banyak Permintaan
                                            </h3>

                                            <p class="text-dark">
                                                Anda melakukan terlalu banyak permintaan dalam waktu singkat.
                                                <br>
                                                Silakan tunggu beberapa saat sebelum mencoba lagi.
                                            </p>
                                        </div>

                                        <a class="btn btn-primary mt-3 me-1" href="{{ route('dashboard') }}">
                                            Kembali ke Halaman Utama
                                        </a>

                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/libs/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/libs/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('assets/libs/waypoints/lib/jquery.waypoints.min.js') }}"></script>
    <script src="{{ asset('assets/libs/jquery.counterup/jquery.counterup.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    <script src="{{ asset('assets/js/peminjaman.js') }}"></script>

</body>

</html>
