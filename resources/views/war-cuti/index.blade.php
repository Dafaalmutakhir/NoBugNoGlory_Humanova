@extends('layouts.war-cuti')

@section('title', 'War Cuti')

@section('content')
    <section class="welcome-row">
        <div>
            <span class="section-kicker">HUMANOVA · PROGRAM KARYAWAN</span>
            <h1>WAR CUTI</h1>
            <p class="welcome-subtitle">Siapa Cepat, Dia Dapat!</p>
        </div>
        <div class="welcome-employee">
            <span class="avatar avatar-large">{{ mb_substr($karyawan->nama, 0, 1) }}</span>
            <span>
                <small>ANDA MASUK SEBAGAI</small>
                <strong>{{ $karyawan->nama }}</strong>
            </span>
        </div>
    </section>

    @if (session('war_cuti_result') === 'claimed')
        <div class="notice notice-success" role="status">
            <span class="notice-icon" aria-hidden="true">✓</span>
            <span>Berhasil! Slot cuti berhasil kamu dapatkan. Pengajuan tercatat dan menunggu persetujuan.</span>
        </div>
    @elseif (session('war_cuti_result') === 'sold_out')
        <div class="notice notice-error" role="alert">
            <span class="notice-icon" aria-hidden="true">!</span>
            <span>Maaf, kuota cuti sudah habis</span>
        </div>
    @elseif (session('war_cuti_result') === 'duplicate')
        <div class="notice notice-warning" role="status">
            <span class="notice-icon" aria-hidden="true">i</span>
            <span>Kamu sudah mendapatkan satu slot pada periode War Cuti ini.</span>
        </div>
    @elseif (session('war_cuti_result') === 'closed')
        <div class="notice notice-warning" role="status">
            <span class="notice-icon" aria-hidden="true">i</span>
            <span>Periode War Cuti sedang ditutup. Coba lagi saat periode dibuka.</span>
        </div>
    @endif

    @if ($period)
        <section class="hero-card">
            <div class="hero-copy">
                <span class="hero-label"><span class="hero-spark" aria-hidden="true">✦</span> PERIODE CUTI</span>
                <h2>{{ $period->nama }}</h2>
                <p>
                    {{ $period->tanggal_mulai->format('d/m/Y') }}
                    <span aria-hidden="true">—</span>
                    {{ $period->tanggal_selesai->format('d/m/Y') }}
                </p>
                <div class="hero-period">
                    <span class="hero-period-icon" aria-hidden="true">▣</span>
                    Pendaftaran {{ $period->pendaftaran_dibuka_pada->format('d/m/Y H:i') }} –
                    {{ $period->pendaftaran_ditutup_pada->format('d/m/Y H:i') }}
                </div>
            </div>

            <div class="hero-action">
                <span class="status-pill {{ $isOpen ? 'status-open' : 'status-closed' }}">
                    <span></span>{{ $isOpen ? 'DIBUKA' : 'DITUTUP' }}
                </span>

                @if (! $isOpen && $period->pendaftaran_dibuka_pada->isFuture())
                    <div class="countdown-block">
                        <span>Pendaftaran dibuka dalam</span>
                        <strong data-countdown="{{ $period->pendaftaran_dibuka_pada->toIso8601String() }}">00:00:00:00</strong>
                        <small>HARI : JAM : MENIT : DETIK</small>
                    </div>
                @else
                    <span class="hero-action-hint">
                        {{ $mySlot ? 'Slot periode ini sudah kamu dapatkan.' : ($isOpen ? 'Kesempatanmu dimulai sekarang.' : 'Tunggu periode berikutnya.') }}
                    </span>
                @endif

                <form method="POST" action="{{ route('war-cuti.store') }}" class="claim-form">
                    @csrf
                    <input type="hidden" name="period_id" value="{{ $period->id }}">
                    <button class="claim-button" type="submit" @disabled(! $isOpen || $mySlot || $availableSlots < 1)>
                        <span class="claim-button-icon" aria-hidden="true">⚡</span>
                        <span>REBUT CUTI SEKARANG</span>
                        <span class="claim-arrow" aria-hidden="true">→</span>
                    </button>
                    @error('period_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </form>
            </div>
            <div class="hero-orbit hero-orbit-one" aria-hidden="true"></div>
            <div class="hero-orbit hero-orbit-two" aria-hidden="true"></div>
        </section>
    @else
        <section class="empty-period">
            <span class="empty-icon" aria-hidden="true">◷</span>
            <div>
                <h2>Belum ada periode War Cuti</h2>
                <p>Periode akan tampil di sini setelah pengelola menyiapkannya.</p>
            </div>
        </section>
    @endif

    <section class="stats-grid" aria-label="Statistik kuota cuti">
        <article class="stat-card">
            <span class="stat-icon stat-icon-navy" aria-hidden="true">▦</span>
            <span class="stat-label">TOTAL KUOTA</span>
            <strong>{{ number_format($period?->kuota_total ?? 0) }}</strong>
            <small>slot tersedia pada periode ini</small>
        </article>
        <article class="stat-card stat-card-highlight">
            <span class="stat-icon stat-icon-blue" aria-hidden="true">◷</span>
            <span class="stat-label">SLOT TERSEDIA</span>
            <strong>{{ number_format($availableSlots) }}</strong>
            <small>jangan sampai kehabisan!</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-green" aria-hidden="true">✓</span>
            <span class="stat-label">SLOT TERISI</span>
            <strong>{{ number_format($slotCount) }}</strong>
            <small>karyawan sudah mendapatkan slot</small>
        </article>
    </section>

    <section class="content-grid">
        <article class="panel status-panel">
            <div class="panel-heading">
                <div>
                    <span class="section-kicker">STATUS ANDA</span>
                    <h2>Pengajuan cuti</h2>
                </div>
                <span class="panel-heading-icon" aria-hidden="true">◉</span>
            </div>

            @if ($mySlot)
                <div class="application-status application-success">
                    <span class="application-check" aria-hidden="true">✓</span>
                    <div>
                        <strong>Slot berhasil didapatkan</strong>
                        <span>Pengajuan: {{ ucfirst($mySlot->cuti->status) }}</span>
                    </div>
                </div>
                @if ($period)
                    <div class="application-detail">
                        <span>Periode cuti</span>
                        <strong>{{ $period->tanggal_mulai->format('d/m/Y') }} – {{ $period->tanggal_selesai->format('d/m/Y') }}</strong>
                    </div>
                @endif
            @else
                <div class="application-status application-pending">
                    <span class="application-check" aria-hidden="true">…</span>
                    <div>
                        <strong>Belum mendapatkan slot</strong>
                        <span>{{ $isOpen ? 'Rebut slot selagi kuota masih tersedia.' : 'Pengajuanmu akan tampil setelah berhasil.' }}</span>
                    </div>
                </div>
                @if ($period)
                    <div class="application-detail">
                        <span>Status periode</span>
                        <strong>{{ $isOpen ? 'Pendaftaran sedang dibuka' : 'Pendaftaran ditutup' }}</strong>
                    </div>
                @endif
            @endif
        </article>

        <article class="panel howto-panel">
            <span class="section-kicker">CARA IKUTAN</span>
            <h2>Siap, set, cuti!</h2>
            <ol class="howto-list">
                <li><span>1</span><p>Pastikan periode War Cuti sudah dibuka.</p></li>
                <li><span>2</span><p>Tekan tombol rebut cuti satu kali.</p></li>
                <li><span>3</span><p>Cek status pengajuanmu di sini.</p></li>
            </ol>
        </article>
    </section>

    <section class="panel winners-panel">
        <div class="panel-heading winners-heading">
            <div>
                <span class="section-kicker">PEMENANG PERIODE INI</span>
                <h2>Karyawan yang berhasil mendapatkan cuti</h2>
            </div>
            <span class="winners-count">{{ number_format($slotCount) }} <small>karyawan</small></span>
        </div>

        @if ($successfulSlots->count() > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>NAMA KARYAWAN</th>
                            <th>WAKTU MENDAPATKAN SLOT</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($successfulSlots as $index => $slot)
                            <tr>
                                <td class="row-number">{{ $successfulSlots->firstItem() + $index }}</td>
                                <td>
                                    <div class="employee-cell">
                                        <span class="avatar avatar-table">{{ mb_substr($slot->karyawan->nama, 0, 1) }}</span>
                                        <strong>{{ $slot->karyawan->nama }}</strong>
                                    </div>
                                </td>
                                <td>{{ $slot->created_at->format('d/m/Y H:i') }}</td>
                                <td><span class="table-status"><span></span>Berhasil</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($successfulSlots instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <div class="pagination-wrap">{{ $successfulSlots->links() }}</div>
            @endif
        @else
            <div class="empty-winners">
                <span aria-hidden="true">✧</span>
                <p>Belum ada karyawan yang mendapatkan slot. Jadilah yang pertama!</p>
            </div>
        @endif
    </section>
@endsection
