@extends('layouts.war-cuti')

@section('title', 'Masuk')

@section('content')
    <section class="login-layout">
        <div class="login-intro">
            <span class="eyebrow eyebrow-light">HUMANOVA · WAR CUTI</span>
            <h1>Siapa Cepat,<br>Dia Dapat!</h1>
            <p>Masuk dengan akun Humanova untuk memilih metode dan mengikuti War Cuti.</p>
            <div class="login-decoration" aria-hidden="true">
                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
            </div>
        </div>

        <div class="login-card">
            <span class="section-kicker">SELAMAT DATANG</span>
            <h2>Masuk ke akunmu</h2>
            <p class="muted-copy">Gunakan email dan password akun Humanova kamu.</p>

            @if (session('status'))
                <div class="notice notice-success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="login-form">
                @csrf
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <label class="remember-option">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button class="primary-button login-submit" type="submit">Masuk ke War Cuti <span aria-hidden="true">→</span></button>
            </form>
            <p class="login-footnote">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai peserta</a>.</p>
        </div>
    </section>
@endsection
