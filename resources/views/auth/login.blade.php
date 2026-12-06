@extends('layouts.auth')

@section('title', 'Login')

@section('content')
    <div class="account-pages pt-5">
        <div class="container">

            <div class="row justify-content-center">

                <div class="col-md-8 col-lg-6 col-xl-5">


                    {{-- Login Card --}}
                    <div class="card">

                        <div class="card-body p-4">

                            {{-- Logo --}}
                            <div class="text-center mb-4">
                                <a href="{{ url('/') }}">
                                    <img src="{{ asset('assets/images/branding/rentify-logo-dark.svg') }}" alt="rentify"
                                        class="rentify-auth-logo">
                                </a>
                            </div>

                            <div class="text-center mb-4">

                                <h4 class="text-uppercase mt-0">
                                    Login
                                </h4>

                                <p class="text-muted mb-0">
                                    Masukkan email dan password untuk masuk ke akun Anda.
                                </p>

                            </div>


                            <form method="POST" action="{{ route('login') }}">

                                @csrf


                                {{-- Email --}}
                                <div class="mb-3">

                                    <label for="email" class="form-label">
                                        Email
                                    </label>

                                    <input id="email" type="email"
                                        class="form-control @error('email') is-invalid @enderror" name="email"
                                        value="{{ old('email') }}" required autocomplete="email" autofocus
                                        placeholder="Masukkan email">

                                    @error('email')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror

                                </div>


                                {{-- Password --}}
                                <div class="mb-3">
                                    <label for="password" class="form-label">
                                        Password
                                    </label>

                                    <div class="position-relative" x-data="{ show: false }">
                                        <input id="password" :type="show ? 'text' : 'password'"
                                            class="form-control pe-5 @error('password') is-invalid @enderror"
                                            name="password" required autocomplete="current-password"
                                            placeholder="Masukkan password">

                                        <button type="button" id="togglePassword" class="password-toggle"
                                            x-on:click="show = !show"
                                            :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                                            <span class="material-icons-outlined" aria-hidden="true"
                                                x-text="show ? 'visibility_off' : 'visibility'">visibility</span>
                                        </button>
                                    </div>
                                    @error('password')
                                        <span class="invalid-feedback d-block" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>


                                {{-- Remember + Forgot --}}
                                <div class="row mb-3">

                                    <div class="col-12">

                                        <div class="form-check">

                                            <input class="form-check-input" type="checkbox" name="remember" id="remember"
                                                {{ old('remember') ? 'checked' : '' }}>

                                            <label class="form-check-label" for="remember">
                                                Ingat Saya
                                            </label>

                                        </div>

                                    </div>


                                    <div class="col-6 text-end">

                                    </div>

                                </div>


                                {{-- Login Button --}}
                                <div class="d-grid">

                                    <button type="submit" class="btn btn-primary">
                                        Login
                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>
    </div>
@endsection
