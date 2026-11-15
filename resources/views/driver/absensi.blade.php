@extends('layouts.driver')
@section('title', 'Absensi Driver')

@push('styles')
<style>
    .absen-hero {
        background: linear-gradient(135deg, var(--navy) 0%, var(--navy2) 100%);
        border-radius: var(--card-radius);
        padding: 20px;
        color: #fff;
        margin-bottom: 16px;
        position: relative;
        overflow: hidden;
    }
    .absen-hero::after {
        content: '';
        position: absolute;
        right: -20px;
        bottom: -20px;
        width: 120px;
        height: 120px;
        background: radial-gradient(circle, var(--accent-glow) 0%, transparent 70%);
        border-radius: 50%;
    }
    .camera-container {
        width: 100%;
        border-radius: 16px;
        overflow: hidden;
        background: #0b1b2b;
        position: relative;
        min-height: 230px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px dashed rgba(0, 173, 239, 0.4);
    }
    .camera-placeholder {
        color: #94a3b8;
        text-align: center;
        padding: 30px 16px;
    }
    .camera-placeholder i {
        font-size: 3.2rem;
        color: #00ADEF;
        margin-bottom: 8px;
        display: block;
    }
    .camera-container canvas {
        width: 100%;
        height: auto;
        display: block;
        border-radius: 14px;
    }
    .btn-capture-round {
        background: linear-gradient(135deg, #00ADEF 0%, #0088cc 100%);
        color: #fff;
        border: 0;
        border-radius: 50%;
        width: 68px;
        height: 68px;
        font-size: 1.6rem;
        display: grid;
        place-items: center;
        box-shadow: 0 6px 20px rgba(0, 173, 239, 0.45);
        transition: transform 0.2s;
        margin: 0 auto;
    }
    .btn-capture-round:active {
        transform: scale(0.92);
    }
    .loc-badge {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 14px;
        font-size: 0.82rem;
    }
    .riwayat-item {
        border-bottom: 1px solid #f1f5f9;
        padding: 12px 0;
    }
    .riwayat-item:last-child {
        border-bottom: 0;
    }
</style>
@endpush

@section('content')
<!-- Hero Card: Rekap Singkat & Status Hari Ini -->
<div class="absen-hero shadow-sm">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="badge bg-light text-dark rounded-pill px-2.5 py-1 small fw-bold">
            <i class="bi bi-calendar3 me-1 text-primary"></i> {{ now()->translatedFormat('d F Y') }}
        </span>
        @if($absenHariIni)
            <span class="badge bg-success text-white rounded-pill px-3 py-1.5 fw-bold">
                <i class="bi bi-check-circle-fill me-1"></i> HADIR HARI INI
            </span>
        @else
            <span class="badge bg-warning text-dark rounded-pill px-3 py-1.5 fw-bold">
                <i class="bi bi-exclamation-circle-fill me-1"></i> BELUM ABSEN
            </span>
        @endif
    </div>
    <div class="mt-2">
        <h5 class="fw-bold mb-0 text-white">{{ $driver->nama }}</h5>
        <div class="text-light opacity-75 small font-monospace"><i class="bi bi-telephone me-1"></i>{{ $driver->no_hp ?? $driver->kode }} &bull; {{ $driver->wilayah ?? 'Armada Blitz' }}</div>
    </div>
</div>

<!-- Status Kehadiran Hari Ini -->
@if(!$absenHariIni)
<!-- Form Absen Masuk (Hadir) -->
<div class="card-app mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="fw-bold text-dark mb-0">
            <i class="bi bi-camera-fill text-primary me-1"></i>
            Ambil Foto Kehadiran
        </h6>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 small">
            Absen Masuk (Hadir)
        </span>
    </div>

    <form id="absenForm" method="POST" action="{{ route('driver.absensi.store') }}">
        @csrf
        <input type="hidden" name="foto" id="fotoData">
        <input type="hidden" name="latitude" id="latInput">
        <input type="hidden" name="longitude" id="lngInput">

        <!-- Area Kamera & Preview Canvas -->
        <div class="camera-container mb-3" id="cameraBox">
            <div class="camera-placeholder" id="cameraPlaceholder">
                <i class="bi bi-camera"></i>
                <div class="fw-bold text-white mb-1">Foto Selfie Kehadiran</div>
                <div class="text-secondary small">Wajib ambil foto untuk menyematkan tanggal & waktu otomatis</div>
            </div>
            <canvas id="fotoCanvas" style="display:none;"></canvas>
        </div>

        <!-- Hidden Input File untuk Kamera -->
        <input type="file" id="cameraInput" accept="image/*" capture="user" style="display:none;">

        <!-- Tombol Buka Kamera -->
        <div class="text-center mb-3">
            <button type="button" class="btn-capture-round" id="btnCapture" title="Buka Kamera">
                <i class="bi bi-camera-fill"></i>
            </button>
            <div class="text-muted small mt-2 fw-medium" id="captureHint">Ketuk tombol di atas untuk berfoto</div>
        </div>

        <!-- Indikator Geolocation GPS -->
        <div class="loc-badge mb-3" id="locBadge">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-geo-alt-fill text-danger fs-5"></i>
                <div class="flex-grow-1" id="locText">
                    <div class="fw-semibold text-dark small">Mendeteksi Posisi GPS...</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Pastikan GPS ponsel Anda aktif</div>
                </div>
                <div class="spinner-border spinner-border-sm text-primary flex-shrink-0" id="locSpinner"></div>
            </div>
        </div>

        <!-- Input Keterangan Opsional -->
        <div class="mb-3">
            <label class="form-label small fw-bold text-secondary mb-1">Catatan Tambahan (Opsional)</label>
            <input type="text" name="keterangan" class="form-control rounded-3 form-control-sm" placeholder="Contoh: Mulai operasional titik Pool..." maxlength="500">
        </div>

        <!-- Tombol Kirim -->
        <button type="submit" class="btn w-100 text-white fw-bold rounded-pill py-2.5 shadow-sm" id="btnSubmit" style="background: var(--navy);" disabled>
            <i class="bi bi-send-check me-1"></i> Kirim Absen Hadir
        </button>
    </form>
</div>
@else
<!-- Kartu Saat Sudah Absen Hari Ini -->
<div class="card-app mb-3 text-center py-4">
    <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-2" style="width: 58px; height: 58px; font-size: 2rem;">
        <i class="bi bi-check-circle-fill"></i>
    </div>
    <h6 class="fw-bold text-dark mt-1 mb-1">Absensi Hari Ini Sudah Tercatat!</h6>
    <p class="text-muted small mb-3">Status Anda hari ini: <strong>HADIR</strong>. Catatan kehadiran Anda telah tersimpan dan terhubung ke penilaian performa.</p>
    
    @if($absenHariIni->foto)
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1.5 btn-lihat-foto"
            data-foto="{{ asset('storage/' . $absenHariIni->foto) }}"
            data-tanggal="{{ $absenHariIni->tanggal->translatedFormat('l, d F Y') }}"
            data-lat="{{ $absenHariIni->latitude }}"
            data-lng="{{ $absenHariIni->longitude }}">
            <i class="bi bi-image me-1"></i> Lihat Foto Absensi Saya
        </button>
    @endif
</div>
@endif

<!-- KARTU REKAP ABSENSI BULANAN -->
<div class="card-app mb-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="fw-bold text-dark mb-0">
            <i class="bi bi-bar-chart-fill text-primary me-1"></i> Rekap Absensi
        </h6>
        <!-- Filter Bulan -->
        <form method="GET" action="{{ route('driver.absensi') }}" class="d-inline-block">
            <input type="month" name="bulan" value="{{ $bulanDipilih }}" class="form-control form-control-sm rounded-pill px-2 py-0.5" style="font-size: 0.78rem;" onchange="this.form.submit()">
        </form>
    </div>

    <!-- Statistik Angka Rekap -->
    <div class="row g-2 mb-3">
        <div class="col-6">
            <div class="p-2.5 rounded-3 bg-light border text-center">
                <div class="text-muted small" style="font-size: 0.75rem;">Total Hadir</div>
                <div class="fs-4 fw-bold text-primary font-monospace">{{ $totalHadirBulanIni }}</div>
                <div class="text-muted small" style="font-size: 0.7rem;">Hari pada bulan ini</div>
            </div>
        </div>
        <div class="col-6">
            <div class="p-2.5 rounded-3 bg-light border text-center">
                <div class="text-muted small" style="font-size: 0.75rem;">Status Kehadiran</div>
                <div class="fs-4 fw-bold text-success font-monospace">{{ $totalHadirBulanIni }}</div>
                <div class="text-muted small" style="font-size: 0.7rem;">Poin kehadiran tercatat</div>
            </div>
        </div>
    </div>

    <!-- Daftar Rekaman Riwayat -->
    <div class="fw-bold small text-secondary mb-2">Riwayat Detail:</div>
    @forelse($riwayat as $item)
        <div class="riwayat-item">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="fw-bold small text-dark">
                        {{ $item->tanggal->translatedFormat('l, d F Y') }}
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                            <i class="bi bi-check2"></i> Hadir
                        </span>
                        @if($item->latitude && $item->longitude)
                            <a href="https://www.google.com/maps?q={{ $item->latitude }},{{ $item->longitude }}" target="_blank" class="text-decoration-none text-muted small" style="font-size: 0.72rem;">
                                <i class="bi bi-geo-alt-fill text-danger"></i> Maps
                            </a>
                        @endif
                    </div>
                </div>
                <div>
                    @if($item->foto)
                        <button type="button" class="btn btn-sm btn-outline-primary border rounded-pill px-2.5 py-1 btn-lihat-foto"
                            data-foto="{{ asset('storage/' . $item->foto) }}"
                            data-tanggal="{{ $item->tanggal->translatedFormat('l, d F Y') }}"
                            data-lat="{{ $item->latitude }}"
                            data-lng="{{ $item->longitude }}"
                            style="font-size: 0.75rem;">
                            <i class="bi bi-image me-1"></i> Foto
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-4 small">
            <i class="bi bi-calendar-x d-block mb-1" style="font-size: 2rem; color: #cbd5e1;"></i>
            Belum ada data absensi pada periode bulan ini.
        </div>
    @endforelse
</div>

<!-- Modal Preview Foto Detail Driver -->
<div class="modal fade" id="driverFotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 pb-0 px-3 pt-3">
                <div>
                    <h6 class="modal-title fw-bold mb-0">Foto Absensi Anda</h6>
                    <small class="text-muted" id="modalTanggalText"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3">
                <div class="rounded-3 overflow-hidden bg-dark shadow-xs">
                    <img id="modalFotoImg" src="" alt="Foto Absen" class="img-fluid" style="max-height: 60vh; object-fit: contain;">
                </div>
                <div class="mt-2 text-muted small" id="modalGpsText"></div>
            </div>
            <div class="modal-footer border-0 p-2">
                <button type="button" class="btn btn-light rounded-pill w-100 btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const cameraInput        = document.getElementById('cameraInput');
    const btnCapture         = document.getElementById('btnCapture');
    const cameraPlaceholder = document.getElementById('cameraPlaceholder');
    const canvas             = document.getElementById('fotoCanvas');
    const fotoData           = document.getElementById('fotoData');
    const latInput           = document.getElementById('latInput');
    const lngInput           = document.getElementById('lngInput');
    const locText            = document.getElementById('locText');
    const locSpinner         = document.getElementById('locSpinner');
    const btnSubmit          = document.getElementById('btnSubmit');
    const captureHint        = document.getElementById('captureHint');
    const driverName         = @json($driver->nama ?? 'Driver');
    const driverKode         = @json($driver->no_hp ?? $driver->kode ?? 'DRV');

    let fotoReady = false;

    function checkReady() {
        if (btnSubmit) {
            btnSubmit.disabled = !fotoReady;
        }
    }

    // === 1. GPS Geolocation Otomatis ===
    if ('geolocation' in navigator) {
        navigator.geolocation.getCurrentPosition(
            function(pos) {
                latInput.value = pos.coords.latitude;
                lngInput.value = pos.coords.longitude;
                if (locText) {
                    locText.innerHTML = '<div class="fw-bold text-success small"><i class="bi bi-check-circle-fill me-1"></i>Titik GPS Berhasil Didapat</div>' +
                        '<div class="font-monospace text-secondary" style="font-size:0.73rem;">' +
                        pos.coords.latitude.toFixed(6) + ', ' + pos.coords.longitude.toFixed(6) + '</div>';
                }
                if (locSpinner) locSpinner.style.display = 'none';
            },
            function(err) {
                if (locText) {
                    locText.innerHTML = '<div class="fw-semibold text-warning small"><i class="bi bi-exclamation-triangle me-1"></i>GPS Tidak Aktif / Ditolak</div>' +
                        '<div class="text-muted" style="font-size:0.72rem;">Absen tetap dapat dilanjutkan tanpa titik koordinat.</div>';
                }
                if (locSpinner) locSpinner.style.display = 'none';
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    } else {
        if (locText) {
            locText.innerHTML = '<div class="text-muted small">Browser tidak mendukung navigasi geolokasi GPS.</div>';
        }
        if (locSpinner) locSpinner.style.display = 'none';
    }

    // === 2. Kamera & Render Timestamp Canvas ===
    if (btnCapture) {
        btnCapture.addEventListener('click', function() {
            cameraInput.click();
        });
    }

    if (cameraInput) {
        cameraInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function(ev) {
                const img = new Image();
                img.onload = function() {
                    const maxW = 1200;
                    let w = img.width;
                    let h = img.height;
                    if (w > maxW) {
                        h = Math.round(h * maxW / w);
                        w = maxW;
                    }

                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');

                    // Gambar foto asli ke canvas
                    ctx.drawImage(img, 0, 0, w, h);

                    // Buat Data Timestamp
                    const now = new Date();
                    const optionsDate = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    const dateFormatted = now.toLocaleDateString('id-ID', optionsDate);
                    const hours   = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    const seconds = String(now.getSeconds()).padStart(2, '0');
                    const timeFormatted = hours + ':' + minutes + ':' + seconds + ' WIB';

                    const lines = [
                        '📅 ' + dateFormatted,
                        '⏰ ' + timeFormatted,
                        '👤 ' + driverName + ' (' + driverKode + ')'
                    ];

                    if (latInput.value && lngInput.value) {
                        lines.push('📍 ' + parseFloat(latInput.value).toFixed(6) + ', ' + parseFloat(lngInput.value).toFixed(6));
                    }

                    const fontSize = Math.max(16, Math.round(w * 0.026));
                    const lineHeight = fontSize * 1.55;
                    const padding = fontSize * 1.2;
                    const boxH = (lines.length * lineHeight) + (padding * 1.8);

                    // Bar Semi-Transparan Bawah
                    ctx.fillStyle = 'rgba(11, 27, 43, 0.78)';
                    ctx.fillRect(0, h - boxH, w, boxH);

                    // Garis aksen cyan atas
                    ctx.fillStyle = '#00ADEF';
                    ctx.fillRect(0, h - boxH, w, Math.max(4, Math.round(fontSize * 0.2)));

                    // Teks timestamp
                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold ' + fontSize + 'px "Plus Jakarta Sans", system-ui, sans-serif';
                    ctx.textBaseline = 'top';

                    lines.forEach(function(line, idx) {
                        ctx.fillText(line, padding, h - boxH + padding + (idx * lineHeight));
                    });

                    // Tampilkan canvas dan sembunyikan placeholder
                    cameraPlaceholder.style.display = 'none';
                    canvas.style.display = 'block';

                    // Simpan data base64 ke input form
                    fotoData.value = canvas.toDataURL('image/jpeg', 0.88);
                    fotoReady = true;
                    if (captureHint) {
                        captureHint.innerHTML = '<span class="text-success fw-bold"><i class="bi bi-check2-circle me-1"></i>Foto berhasil diambil & ber-timestamp!</span> (Ketuk lagi jika ingin foto ulang)';
                    }
                    checkReady();
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    // === 3. Submit Validation ===
    const form = document.getElementById('absenForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!fotoData.value) {
                e.preventDefault();
                alert('Silakan ambil foto kehadiran terlebih dahulu!');
                return;
            }
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Mengirim Absen...';
        });
    }

    // === 4. Modal Lihat Foto Driver ===
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-lihat-foto');
        if (!btn) return;
        e.preventDefault();
        const fotoUrl = btn.dataset.foto;
        const tanggal = btn.dataset.tanggal;
        const lat = btn.dataset.lat;
        const lng = btn.dataset.lng;

        document.getElementById('modalFotoImg').src = fotoUrl;
        document.getElementById('modalTanggalText').textContent = tanggal;
        const gpsEl = document.getElementById('modalGpsText');
        if (lat && lng) {
            gpsEl.innerHTML = '<i class="bi bi-geo-alt-fill text-danger me-1"></i>' + parseFloat(lat).toFixed(5) + ', ' + parseFloat(lng).toFixed(5);
        } else {
            gpsEl.textContent = '';
        }
        new bootstrap.Modal(document.getElementById('driverFotoModal')).show();
    });
})();
</script>
@endpush
