@extends('layouts.war-cuti')

@section('title', 'Perbandingan OCC vs 2PL')

@section('content')
    <section class="welcome-row">
        <div>
            <span class="section-kicker">HUMANOVA — WAR CUTI</span>
            <h1>Perbandingan OCC vs 2PL</h1>
            <p class="welcome-subtitle">
                {{ $period ? 'Data transaksi aktual untuk '.$period->nama : 'Belum ada periode War Cuti.' }}
            </p>
        </div>
        <a class="secondary-button" href="{{ route('war-cuti.method.create') }}">Pilih metode</a>
    </section>

    <section class="panel comparison-panel">
        <div class="table-wrap">
            <table class="comparison-table">
                <thead>
                    <tr>
                        <th>PARAMETER</th>
                        <th>OCC</th>
                        <th>2PL</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th>Total kuota</th>
                        <td>{{ number_format($comparison['occ']['quota']?->quota_total ?? 0) }}</td>
                        <td>{{ number_format($comparison['2pl']['quota']?->quota_total ?? 0) }}</td>
                    </tr>
                    <tr>
                        <th>Slot terisi</th>
                        <td>{{ number_format($comparison['occ']['quota']?->slots_filled ?? 0) }}</td>
                        <td>{{ number_format($comparison['2pl']['quota']?->slots_filled ?? 0) }}</td>
                    </tr>
                    <tr>
                        <th>Slot tersedia</th>
                        <td>{{ number_format(max(0, ($comparison['occ']['quota']?->quota_total ?? 0) - ($comparison['occ']['quota']?->slots_filled ?? 0))) }}</td>
                        <td>{{ number_format(max(0, ($comparison['2pl']['quota']?->quota_total ?? 0) - ($comparison['2pl']['quota']?->slots_filled ?? 0))) }}</td>
                    </tr>
                    <tr>
                        <th>Jumlah konflik concurrency</th>
                        <td>{{ number_format($comparison['occ']['statistics']['conflicts']) }}</td>
                        <td>{{ number_format($comparison['2pl']['statistics']['conflicts']) }}</td>
                    </tr>
                    <tr>
                        <th>Transaksi berhasil</th>
                        <td>{{ number_format($comparison['occ']['statistics']['successful']) }}</td>
                        <td>{{ number_format($comparison['2pl']['statistics']['successful']) }}</td>
                    </tr>
                    <tr>
                        <th>Transaksi gagal</th>
                        <td>{{ number_format($comparison['occ']['statistics']['failed']) }}</td>
                        <td>{{ number_format($comparison['2pl']['statistics']['failed']) }}</td>
                    </tr>
                    <tr>
                        <th>Rata-rata waktu transaksi</th>
                        <td>{{ number_format($comparison['occ']['statistics']['average_duration'], 3) }} ms</td>
                        <td>{{ number_format($comparison['2pl']['statistics']['average_duration'], 3) }} ms</td>
                    </tr>
                    <tr>
                        <th>Rata-rata waktu akuisisi lock</th>
                        <td>—</td>
                        <td>{{ number_format($comparison['2pl']['statistics']['average_lock_wait'], 3) }} ms</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="comparison-note">
            Statistik dihitung dari transaksi backend yang tercatat. Konflik OCC berasal dari versi yang berubah;
            konflik 2PL hanya dihitung saat terjadi deadlock atau lock timeout. Kuota habis dicatat sebagai transaksi gagal,
            bukan konflik concurrency.
        </p>
    </section>
@endsection
