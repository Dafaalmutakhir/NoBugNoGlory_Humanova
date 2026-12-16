@extends('layouts.war-cuti')

@section('title', 'Pilih Metode')

@section('content')
    <section class="welcome-row">
        <div>
            <span class="section-kicker">HUMANOVA — WAR CUTI</span>
            <h1>Pilih Metode Concurrency Control</h1>
            <p class="welcome-subtitle">Pilih metode simulasi yang ingin kamu ikuti.</p>
        </div>
        <a class="secondary-button" href="{{ route('war-cuti.comparison') }}">Lihat perbandingan hasil</a>
    </section>

    @if (session('war_cuti_result') === 'no_period')
        <div class="notice notice-warning" role="status">Belum ada periode War Cuti yang dapat dipilih.</div>
    @elseif (session('war_cuti_result') === 'selection_required')
        <div class="notice notice-warning" role="status">Pilih metode concurrency control terlebih dahulu.</div>
    @endif

    @if ($period)
        <p class="method-period">Periode: <strong>{{ $period->nama }}</strong></p>
    @endif

    <section class="method-grid" aria-label="Pilihan metode concurrency control">
        <article class="method-card">
            <div class="method-card-top">
                <span class="method-tag">METODE 01</span>
                <span class="method-code">OCC</span>
            </div>
            <h2>Optimistic Concurrency Control</h2>
            <p>Sistem mengizinkan transaksi berjalan tanpa mengunci data sejak awal dan melakukan validasi konflik sebelum commit.</p>
            <div class="method-quota">
                <span>Total kuota per periode</span>
                <strong>{{ number_format($quotas->get('occ')?->quota_total ?? 50) }} slot</strong>
            </div>
            <form method="POST" action="{{ route('war-cuti.method.store') }}">
                @csrf
                <input type="hidden" name="method" value="occ">
                <button class="primary-button method-button" type="submit" @disabled($period === null)>PILIH OCC <span aria-hidden="true">→</span></button>
            </form>
        </article>

        <article class="method-card method-card-lock">
            <div class="method-card-top">
                <span class="method-tag">METODE 02</span>
                <span class="method-code">2PL</span>
            </div>
            <h2>Two-Phase Locking</h2>
            <p>Sistem menggunakan mekanisme lock untuk mengendalikan akses bersamaan terhadap data kuota cuti.</p>
            <div class="method-quota">
                <span>Total kuota per periode</span>
                <strong>{{ number_format($quotas->get('2pl')?->quota_total ?? 50) }} slot</strong>
            </div>
            <form method="POST" action="{{ route('war-cuti.method.store') }}">
                @csrf
                <input type="hidden" name="method" value="2pl">
                <button class="primary-button method-button" type="submit" @disabled($period === null)>PILIH 2PL <span aria-hidden="true">→</span></button>
            </form>
        </article>
    </section>
@endsection
