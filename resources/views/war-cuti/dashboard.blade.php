@extends('layouts.war-cuti')

@section('title', 'War Cuti '.$method->value)

@section('content')
    <section class="welcome-row">
        <div>
            <span class="section-kicker">HUMANOVA — WAR CUTI</span>
            <h1>WAR CUTI · {{ strtoupper($method->value) }}</h1>
            <p class="welcome-subtitle">Metode aktif: {{ $method === \App\Enums\WarCutiMethod::Occ ? 'Optimistic Concurrency Control' : 'Two-Phase Locking' }}</p>
        </div>
        <div class="welcome-employee">
            <span class="avatar avatar-large">{{ mb_substr($user->name, 0, 1) }}</span>
            <span>
                <small>ANDA MASUK SEBAGAI</small>
                <strong>{{ $user->name }}</strong>
            </span>
        </div>
    </section>

    @if (session('war_cuti_result') === 'claimed')
        <div class="notice notice-success" role="status">
            <span class="notice-icon" aria-hidden="true">✓</span>
            <span>Berhasil! Slot {{ strtoupper($method->value) }} berhasil kamu dapatkan.</span>
        </div>
    @elseif (session('war_cuti_result') === 'conflict')
        <div class="notice notice-warning" role="alert">
            <span class="notice-icon" aria-hidden="true">!</span>
            <span>Transaksi mengalami konflik versi. Muat ulang kuota dan coba kembali.</span>
        </div>
    @elseif (session('war_cuti_result') === 'sold_out')
        <div class="notice notice-error" role="alert">
            <span class="notice-icon" aria-hidden="true">!</span>
            <span>Maaf, kuota metode {{ strtoupper($method->value) }} sudah habis.</span>
        </div>
    @elseif (session('war_cuti_result') === 'duplicate')
        <div class="notice notice-warning" role="status">
            <span class="notice-icon" aria-hidden="true">i</span>
            <span>Kamu sudah mendapatkan satu slot {{ strtoupper($method->value) }} pada periode ini.</span>
        </div>
    @elseif (session('war_cuti_result') === 'closed')
        <div class="notice notice-warning" role="status">
            <span class="notice-icon" aria-hidden="true">i</span>
            <span>Periode War Cuti sedang ditutup. Coba lagi saat periode dibuka.</span>
        </div>
    @elseif (session('war_cuti_result') === 'failed')
        <div class="notice notice-error" role="alert">
            <span class="notice-icon" aria-hidden="true">!</span>
            <span>Transaksi tidak dapat diselesaikan setelah beberapa percobaan. Silakan coba kembali.</span>
        </div>
    @endif

    <section class="hero-card">
        <div class="hero-copy">
            <span class="hero-label"><span class="hero-spark" aria-hidden="true">✦</span> PERIODE CUTI</span>
            <h2>{{ $period->nama }}</h2>
            <p>{{ $period->tanggal_mulai->format('d/m/Y') }} — {{ $period->tanggal_selesai->format('d/m/Y') }}</p>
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
            <span class="hero-action-hint">
                {{ $myClaim ? 'Slot metode ini sudah kamu dapatkan.' : ($isOpen ? 'Kuota mode ini terpisah dari metode lainnya.' : 'Tunggu periode berikutnya.') }}
            </span>
            <form method="POST" action="{{ route('war-cuti.store') }}" class="claim-form">
                @csrf
                <input type="hidden" name="period_id" value="{{ $period->id }}">
                <input type="hidden" name="version" value="{{ $quota->version }}">
                <button class="claim-button" type="submit" @disabled(! $isOpen || $myClaim || $availableSlots < 1)>
                    <span class="claim-button-icon" aria-hidden="true">⚡</span>
                    <span>REBUT SLOT {{ strtoupper($method->value) }}</span>
                    <span class="claim-arrow" aria-hidden="true">→</span>
                </button>
                @error('period_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
                @error('version')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </form>
        </div>
        <div class="hero-orbit hero-orbit-one" aria-hidden="true"></div>
        <div class="hero-orbit hero-orbit-two" aria-hidden="true"></div>
    </section>

    <section class="stats-grid" aria-label="Statistik kuota cuti {{ strtoupper($method->value) }}">
        <article class="stat-card">
            <span class="stat-icon stat-icon-navy" aria-hidden="true">▦</span>
            <span class="stat-label">TOTAL KUOTA {{ strtoupper($method->value) }}</span>
            <strong>{{ number_format($quota->quota_total) }}</strong>
            <small>slot terpisah untuk metode ini</small>
        </article>
        <article class="stat-card stat-card-highlight">
            <span class="stat-icon stat-icon-blue" aria-hidden="true">◷</span>
            <span class="stat-label">SLOT TERSEDIA</span>
            <strong>{{ number_format($availableSlots) }}</strong>
            <small>kuota tersisa</small>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-green" aria-hidden="true">✓</span>
            <span class="stat-label">SLOT TERISI</span>
            <strong>{{ number_format($slotCount) }}</strong>
            <small>peserta berhasil mendapatkan slot</small>
        </article>
    </section>

    <section class="content-grid">
        <article class="panel status-panel">
            <div class="panel-heading">
                <div>
                    <span class="section-kicker">STATUS ANDA</span>
                    <h2>Pengajuan {{ strtoupper($method->value) }}</h2>
                </div>
                <span class="panel-heading-icon" aria-hidden="true">◉</span>
            </div>

            @if ($myClaim)
                <div class="application-status application-success">
                    <span class="application-check" aria-hidden="true">✓</span>
                    <div>
                        <strong>Slot berhasil didapatkan</strong>
                        <span>
                            {{ $myClaim->cuti ? 'Pengajuan cuti: '.ucfirst($myClaim->cuti->status) : 'Akun peserta War Cuti terdaftar.' }}
                        </span>
                    </div>
                </div>
                <div class="application-detail">
                    <span>Waktu klaim</span>
                    <strong>{{ $myClaim->created_at->format('d/m/Y H:i:s') }}</strong>
                </div>
            @else
                <div class="application-status application-pending">
                    <span class="application-check" aria-hidden="true">…</span>
                    <div>
                        <strong>Belum mendapatkan slot</strong>
                        <span>{{ $isOpen ? 'Klaim satu slot saat pendaftaran masih terbuka.' : 'Pengajuanmu akan tampil setelah berhasil.' }}</span>
                    </div>
                </div>
            @endif
        </article>

        <article class="panel howto-panel">
            <span class="section-kicker">HASIL TRANSAKSI</span>
            <h2>Statistik aktual {{ strtoupper($method->value) }}</h2>
            <dl class="transaction-stats">
                <div><dt>Berhasil</dt><dd>{{ number_format($statistics['successful']) }}</dd></div>
                <div><dt>Gagal</dt><dd>{{ number_format($statistics['failed']) }}</dd></div>
                <div><dt>Konflik concurrency</dt><dd>{{ number_format($statistics['conflicts']) }}</dd></div>
                <div><dt>Rata-rata waktu</dt><dd>{{ number_format($statistics['average_duration'], 3) }} ms</dd></div>
            </dl>
            <a class="text-link" href="{{ route('war-cuti.comparison') }}">Bandingkan hasil OCC dan 2PL →</a>
        </article>
    </section>

    <section class="panel winners-panel">
        <div class="panel-heading winners-heading">
            <div>
                <span class="section-kicker">PESERTA BERHASIL · {{ strtoupper($method->value) }}</span>
                <h2>Peserta yang berhasil mendapatkan slot</h2>
            </div>
            <span class="winners-count">{{ number_format($slotCount) }} <small>peserta</small></span>
        </div>

        @if ($successfulClaims->count() > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>#</th><th>NAMA PESERTA</th><th>WAKTU KLAIM</th><th>STATUS</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($successfulClaims as $index => $claim)
                            <tr>
                                <td class="row-number">{{ $successfulClaims->firstItem() + $index }}</td>
                                <td>
                                    <div class="employee-cell">
                                        <span class="avatar avatar-table">{{ mb_substr($claim->user->name, 0, 1) }}</span>
                                        <strong>{{ $claim->user->name }}</strong>
                                    </div>
                                </td>
                                <td>{{ $claim->created_at->format('d/m/Y H:i:s') }}</td>
                                <td><span class="table-status"><span></span>Berhasil</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $successfulClaims->links() }}</div>
        @else
            <div class="empty-winners">
                <span aria-hidden="true">✧</span>
                <p>Belum ada peserta yang mendapatkan slot {{ strtoupper($method->value) }}.</p>
            </div>
        @endif
    </section>

    @if ($legacySlots->isNotEmpty())
        <section class="panel winners-panel legacy-winners-panel">
            <div class="panel-heading winners-heading">
                <div>
                    <span class="section-kicker">RIWAYAT PENGAJUAN LAMA</span>
                    <h2>Slot sebelum pemisahan metode</h2>
                </div>
                <span class="winners-count">{{ number_format($legacySlots->count()) }} <small>slot</small></span>
            </div>
            <p class="comparison-note">Data lama tetap ditampilkan, tetapi tidak dimasukkan ke statistik OCC atau 2PL karena metode concurrency-nya tidak tercatat.</p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>NAMA KARYAWAN</th><th>WAKTU KLAIM</th><th>STATUS</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($legacySlots as $legacySlot)
                            <tr>
                                <td>{{ $legacySlot->karyawan->nama }}</td>
                                <td>{{ $legacySlot->created_at->format('d/m/Y H:i:s') }}</td>
                                <td>{{ ucfirst($legacySlot->cuti->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
