@extends('layouts.driver')
@section('title', 'Performa Saya - ' . $driver->nama)

@php
    $fmt = function ($v) {
        $n = (float) $v;
        return abs($n - round($n)) < 0.0001
            ? number_format($n, 0)
            : rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
    };
    $jmlKriteria = $nilais->count();
@endphp

@section('content')
<!-- Filter Periode & Greeting -->
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <div class="text-muted small">Selamat Datang,</div>
        <h5 class="fw-bold mb-0 text-dark">{{ $driver->nama }}</h5>
    </div>
    <form method="GET" action="{{ route('driver.dashboard') }}">
        <select name="periode" class="form-select form-select-sm rounded-pill fw-semibold shadow-sm border-0" onchange="this.form.submit()" style="background-color: #fff;">
            @foreach($periods as $p)
                <option value="{{ $p }}" {{ $periode === $p ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::parse($p)->translatedFormat('F Y') }}
                </option>
            @endforeach
        </select>
    </form>
</div>

<!-- Pengingat Absensi Hari Ini (Bisa Ditutup dengan Klik X) -->
@if(isset($sudahAbsenHariIni) && !$sudahAbsenHariIni)
    <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm p-3 mb-3 d-flex align-items-center gap-3" role="alert" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-left: 5px solid #f59e0b !important;">
        <div class="rounded-circle bg-white text-warning d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.3rem;">
            <i class="bi bi-bell-fill text-warning"></i>
        </div>
        <div class="flex-grow-1 pe-2">
            <div class="fw-bold text-dark" style="font-size: 0.92rem;">Pengingat Absensi!</div>
            <div class="text-secondary small mb-2" style="font-size: 0.78rem;">Anda belum mengambil foto absen kehadiran untuk hari ini.</div>
            <a href="{{ route('driver.absensi') }}" class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3 py-1 shadow-xs" style="font-size: 0.75rem;">
                <i class="bi bi-camera-fill me-1"></i> Absen Sekarang
            </a>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

<!-- Hero Card: Status Peringkat Driver -->
<div class="driver-hero-card">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <span class="badge bg-white text-dark rounded-pill px-2.5 py-1 small fw-bold">
            <i class="bi bi-telephone-fill text-primary me-1"></i>{{ $driver->no_hp ?? $driver->kode }}
        </span>
        <span class="small text-white-50">
            <i class="bi bi-geo-alt-fill text-warning me-1"></i>{{ $driver->wilayah ?? 'Armada Blitz' }}
        </span>
    </div>

    @if($hasilDriver)
        <div class="d-flex align-items-center gap-3">
            <div style="width: 58px; height: 58px; background: #fff; border-radius: 16px; display: grid; place-items: center; color: var(--navy); font-size: 1.6rem; font-weight: 900; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                @if($hasilDriver->ranking == 1) 🥇
                @elseif($hasilDriver->ranking == 2) 🥈
                @elseif($hasilDriver->ranking == 3) 🥉
                @else #{{ $hasilDriver->ranking }}
                @endif
            </div>
            <div class="flex-grow-1">
                <div class="small text-white-50" style="line-height: 1;">
                    Peringkat Kinerja Anda
                </div>
                <div class="fs-5 fw-bold text-white mt-1">
                    Juara #{{ $hasilDriver->ranking }} <span class="fs-6 fw-normal text-white-50">dari {{ $totalEvaluasi }} Driver</span>
                </div>
                <div class="small mt-1" style="color: var(--accent);">
                    Skor Kinerja: <strong>{{ number_format($hasilDriver->nilai_preferensi, 4) }}</strong>
                </div>
            </div>
        </div>
        <a href="{{ route('driver.pdf', ['periode' => $periode]) }}" class="btn btn-light btn-sm rounded-pill fw-semibold mt-3 w-100 shadow-sm">
            <i class="bi bi-file-earmark-pdf text-danger me-1"></i> Unduh Ringkasan Kinerja (PDF)
        </a>
    @else
        <div class="text-center py-2 text-warning small">
            <i class="bi bi-info-circle me-1"></i> Penilaian periode ini belum dihitung oleh Admin.
        </div>
    @endif
</div>

<!-- Capaian Indikator Kinerja Driver -->
<div class="d-flex align-items-center justify-content-between mb-2">
    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-1">
        <i class="bi bi-clipboard2-check-fill text-primary me-1"></i>
        <span>Pencapaian Kinerja Saya</span>
    </h6>
    <span class="badge bg-light text-secondary small border">{{ $jmlKriteria }} Aspek Penilaian</span>
</div>

<div class="row g-2 mb-3">
    @forelse($nilais as $n)
        <div class="col-6">
            <div class="card-app p-3 text-center h-100">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill mb-2 px-2.5 py-1" style="font-size: 0.68rem;">
                    Bobot: {{ (int) round($n->criteria->bobot * 100) }}%
                </span>
                <div class="text-muted text-truncate mb-1" style="font-size: 0.74rem;">{{ $n->criteria->nama }}</div>
                <div class="fs-5 fw-bold text-dark">{{ $fmt($n->nilai) }}</div>
                <div class="text-muted" style="font-size: 0.7rem;">{{ $n->criteria->satuan ?: 'poin' }}</div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card-app text-center py-3 text-muted small">
                Belum ada rincian capaian untuk periode ini.
            </div>
        </div>
    @endforelse
</div>

<!-- Saran & Tips untuk Menjadi Juara 1 -->
@if($rincian)
<div class="card-app mb-3">
    <h6 class="fw-bold mb-2 text-dark">
        <i class="bi bi-lightbulb-fill text-warning me-1"></i>Saran untuk Naik Peringkat
    </h6>
    @if($rincian['is_juara1'])
        <div class="alert alert-success py-2.5 px-3 small mb-0 rounded-4 border-0">
            <i class="bi bi-trophy-fill text-warning me-1"></i>
            <strong>Luar biasa!</strong> Anda adalah driver terbaik peringkat #1 di periode ini. Pertahankan terus kinerja terbaik Anda!
        </div>
    @elseif($rincian['juara1'])
        <p class="small text-muted mb-2">
            Juara 1 bulan ini diraih oleh: <strong>{{ $rincian['juara1']->nama }}</strong>.
            Tingkatkan poin di bawah ini agar peringkat Anda cepat naik:
        </p>
        @forelse($rincian['saran_utama'] as $s)
            <div class="d-flex gap-2 align-items-start mb-2 p-2.5 rounded-3 border" style="background:#fffbeb; border-color: #fef08a !important;">
                <i class="bi bi-arrow-up-circle-fill text-warning mt-0.5"></i>
                <div class="small mb-0 text-dark">{{ $s['saran'] }}</div>
            </div>
        @empty
            <div class="small text-muted mb-0">Performa Anda sudah sangat dekat dengan juara 1. Tetap semangat!</div>
        @endforelse
        @if($rincian['saran_utama'])
            <p class="text-muted mb-0 mt-2" style="font-size:0.72rem;">
                <i class="bi bi-info-circle me-1"></i>Fokus pada saran di atas agar skor performa Anda naik lebih cepat di periode berikutnya.
            </p>
        @endif
    @endif
</div>
@endif

<!-- Grafik Tren Performa Driver -->
@if($tren->count())
<div class="card-app mb-3">
    <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-graph-up-arrow text-success me-1"></i>Perkembangan Performa Anda</h6>
    @if($tren->count() === 1)
        <p class="small text-muted mb-0">Grafik perkembangan akan tampil setelah Anda memiliki riwayat penilaian lebih dari 1 bulan.</p>
    @else
        <canvas id="trenDriverChart" height="160"></canvas>
    @endif
</div>
@endif

<!-- Podium Mini Top 3 Driver Bulan Ini -->
<div class="card-app mb-3">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-trophy-fill text-warning me-1"></i>Top 3 Driver Bulan Ini</h6>
        <a href="{{ route('driver.leaderboard', ['periode' => $periode]) }}" class="small text-decoration-none fw-semibold">Lihat Semua &rarr;</a>
    </div>

    @if($top3->count() >= 3)
        <div class="podium-box">
            <!-- Juara 2 -->
            <div class="p-col p2">
                <div class="medal">🥈</div>
                <div class="name">{{ $top3[1]->driver->nama }}</div>
                <div class="score">Skor: {{ number_format($top3[1]->nilai_preferensi, 4) }}</div>
                <span class="badge bg-white text-dark mt-2 py-1 px-2 rounded-pill" style="font-size: 0.65rem;">#2</span>
            </div>
            <!-- Juara 1 -->
            <div class="p-col p1">
                <div class="medal">🥇</div>
                <div class="name">{{ $top3[0]->driver->nama }}</div>
                <div class="score">Skor: {{ number_format($top3[0]->nilai_preferensi, 4) }}</div>
                <span class="badge bg-white text-dark mt-2 py-1 px-2 rounded-pill" style="font-size: 0.65rem;">#1 Terbaik</span>
            </div>
            <!-- Juara 3 -->
            <div class="p-col p3">
                <div class="medal">🥉</div>
                <div class="name">{{ $top3[2]->driver->nama }}</div>
                <div class="score">Skor: {{ number_format($top3[2]->nilai_preferensi, 4) }}</div>
                <span class="badge bg-white text-dark mt-2 py-1 px-2 rounded-pill" style="font-size: 0.65rem;">#3</span>
            </div>
        </div>
    @else
        <div class="text-center py-3 text-muted small">
            Data klasemen peringkat bulan ini belum lengkap.
        </div>
    @endif
</div>

<!-- Riwayat Penilaian Kinerja Driver -->
<div class="card-app mb-2">
    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-clock-history text-info me-1"></i>Riwayat Performa Anda</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.82rem;">
            <thead class="table-light">
                <tr class="text-muted">
                    <th>Bulan</th>
                    <th>Skor Kinerja</th>
                    <th class="text-end">Peringkat</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayat as $rw)
                    <tr class="{{ $rw->periode === $periode ? 'table-primary fw-bold' : '' }}">
                        <td>
                            <i class="bi bi-calendar3 me-1 text-primary"></i>
                            {{ \Carbon\Carbon::parse($rw->periode)->translatedFormat('F Y') }}
                        </td>
                        <td>{{ number_format($rw->nilai_preferensi, 4) }}</td>
                        <td class="text-end">
                            <span class="badge {{ $rw->ranking <= 3 ? 'bg-warning text-dark' : 'bg-secondary' }} rounded-pill px-2.5 py-1">
                                Juara #{{ $rw->ranking }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-muted py-3">Belum ada riwayat penilaian sebelumnya.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@if(isset($tren) && $tren->count() > 1)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const trenLabels = @json($tren->map(fn ($r) => \Carbon\Carbon::parse($r->periode)->translatedFormat('M Y'))->values());
    const trenSkor = @json($tren->pluck('nilai_preferensi')->map(fn ($v) => (float) $v)->values());
    const trenRank = @json($tren->pluck('ranking')->map(fn ($v) => (int) $v)->values());
    const ctx = document.getElementById('trenDriverChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: trenLabels,
                datasets: [{
                    label: 'Skor Performa',
                    data: trenSkor,
                    borderColor: '#00ADEF',
                    backgroundColor: 'rgba(0, 173, 239, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#0b1b2b'
                }]
            },
            options: {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            afterLabel: (item) => 'Peringkat Juara #' + trenRank[item.dataIndex]
                        }
                    }
                },
                scales: {
                    y: { min: 0, max: 1, ticks: { font: { size: 10 } } },
                    x: { ticks: { font: { size: 10 } } }
                }
            }
        });
    }
</script>
@endpush
@endif
