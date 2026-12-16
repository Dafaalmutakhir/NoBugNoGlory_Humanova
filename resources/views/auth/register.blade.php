@extends('layouts.war-cuti')

@section('title', 'Daftar')

@section('content')
    <section class="login-layout">
        <div class="login-intro">
            <span class="eyebrow eyebrow-light">HUMANOVA · WAR CUTI</span>
            <h1>Buat akun,<br>pilih caramu.</h1>
            <p>Daftar sebagai peserta War Cuti tanpa perlu akun karyawan HRSystem.</p>
            <div class="login-decoration" aria-hidden="true">
                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
            </div>
        </div>

        <div class="login-card">
            <span class="section-kicker">AKUN PESERTA</span>
            <h2>Daftar Humanova</h2>
            <p class="muted-copy">Buat akun baru untuk mengikuti simulasi War Cuti.</p>

            <form method="POST" action="{{ route('register.store') }}" class="login-form">
                @csrf
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
                @error('name')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <label for="password_confirmation">Konfirmasi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>

                <button class="primary-button login-submit" type="submit">Buat akun peserta <span aria-hidden="true">→</span></button>
            </form>
            <p class="login-footnote">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>.</p>
        </div>
    </section>
@endsection
