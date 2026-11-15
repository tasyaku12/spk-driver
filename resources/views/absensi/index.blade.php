@extends('layouts.spk')
@section('title', 'Data Absensi')
@section('subtitle', 'Manajemen data absensi driver — verifikasi foto timestamp, waktu, dan titik GPS')

@section('content')
<!-- Banner Info -->
<div class="alert alert-info border-0 shadow-sm rounded-4 p-3 mb-4 d-flex align-items-center gap-3" style="background: linear-gradient(135deg, #e0f2fe 0%, #f0f9ff 100%); border-left: 4px solid #00ADEF !important;">
    <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center shadow-xs flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.3rem;">
        <i class="bi bi-calendar-check-fill text-primary"></i>
    </div>
    <div class="flex-grow-1">
        <div class="fw-bold text-dark mb-0.5" style="font-size: 0.95rem;">
            Data Absensi Driver &bull; Terintegrasi Langsung ke SPK
        </div>
        <div class="text-secondary small" style="font-size: 0.82rem; line-height: 1.4;">
            Seluruh rekaman absensi kehadiran dengan verifikasi foto ber-timestamp otomatis menghitung jumlah kehadiran bulanan dan mengisinya ke kriteria <strong>Kehadiran (C_ABS)</strong> pada menu penilaian SAW.
        </div>
    </div>
</div>

<!-- Statistik KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card-soft shadow-sm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; font-size: 1.4rem;">
                    <i class="bi bi-person-check-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Hadir Hari Ini</div>
                    <div class="fs-5 fw-bold text-dark lh-sm font-monospace">{{ $absenHariIni }} Driver</div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ now()->translatedFormat('d F Y') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card-soft shadow-sm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; font-size: 1.4rem;">
                    <i class="bi bi-person-dash-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Belum Hadir</div>
                    <div class="fs-5 fw-bold text-dark lh-sm font-monospace">{{ $belumAbsen }} Driver</div>
                    <div class="text-muted" style="font-size: 0.75rem;">Dari total {{ $totalDrivers }} driver aktif</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card-soft shadow-sm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; font-size: 1.4rem;">
                    <i class="bi bi-journal-check"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Rekaman Bulan Ini</div>
                    <div class="fs-5 fw-bold text-dark lh-sm font-monospace">{{ number_format($totalBulanIni) }} Data</div>
                    <div class="text-muted" style="font-size: 0.75rem;">Periode {{ $bulan }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card-soft shadow-sm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-info-subtle text-info d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; font-size: 1.4rem;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium">Total Armada Driver</div>
                    <div class="fs-5 fw-bold text-dark lh-sm font-monospace">{{ $totalDrivers }} Driver</div>
                    <div class="text-muted" style="font-size: 0.75rem;">Database pengemudi</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Search Card -->
<div class="card-soft shadow-sm border-0 mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="{{ route('absensi.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">Cari Driver</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ $q }}" class="form-control border-start-0" placeholder="Ketik nama / kode driver...">
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-bold text-secondary mb-1">Periode Bulan</label>
                <input type="month" name="bulan" value="{{ $bulan }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-6 col-md-2">
                <label class="form-label small fw-bold text-secondary mb-1">Tanggal Spesifik</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1.5 py-1.5 shadow-xs">
                    <i class="bi bi-funnel-fill"></i> <span>Terapkan Filter</span>
                </button>
                @if($q || $tanggal || $bulan !== now()->format('Y-m'))
                    <a href="{{ route('absensi.index') }}" class="btn btn-sm btn-light border d-inline-flex align-items-center justify-content-center gap-1 py-1.5 text-secondary shadow-xs" title="Reset Filter">
                        <i class="bi bi-x-circle text-danger"></i> <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Tabel Absensi -->
<div class="card-soft shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary p-2 rounded-3">
                <i class="bi bi-calendar-check fs-6"></i>
            </span>
            <h6 class="fw-bold mb-0 text-dark">Daftar Rekaman Absensi</h6>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-danger d-none align-items-center gap-1 px-3 py-1.5 rounded-3" id="bulkDeleteBtn" title="Hapus absensi terpilih">
                <i class="bi bi-trash3"></i>
                <span>Hapus Terpilih (<span id="selectedCount">0</span>)</span>
            </button>
            <span class="badge bg-light text-secondary border px-2.5 py-1 small rounded-pill">
                Menampilkan {{ $absensis->firstItem() ?? 0 }} - {{ $absensis->lastItem() ?? 0 }} dari {{ $absensis->total() }} Data
            </span>
        </div>
    </div>

    <form method="POST" action="{{ route('absensi.bulk-delete') }}" id="bulkDeleteForm">
        @csrf
        @method('DELETE')

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 42px;" class="py-3 px-3 text-center">
                            <input type="checkbox" class="form-check-input" id="checkAll" style="cursor:pointer;" title="Pilih semua">
                        </th>
                        <th style="min-width: 170px;" class="py-3 px-3">Driver</th>
                        <th style="min-width: 140px;" class="py-3 px-3">Tanggal Absen</th>
                        <th style="min-width: 90px;" class="py-3 px-3 text-center">Status</th>
                        <th style="min-width: 140px;" class="py-3 px-3 text-center">Foto Verifikasi</th>
                        <th style="min-width: 160px;" class="py-3 px-3">Lokasi GPS</th>
                        <th style="width: 60px;" class="py-3 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($absensis as $a)
                        @php
                            $fotoUrl = $a->foto ? asset('storage/' . $a->foto) : null;
                        @endphp
                        <tr>
                            <td class="py-3 px-3 text-center">
                                <input type="checkbox" class="form-check-input abs-checkbox" name="ids[]" value="{{ $a->id }}" style="cursor:pointer;">
                            </td>
                            <td class="py-3 px-3">
                                <div class="fw-bold text-dark" style="font-size: 0.88rem;">{{ $a->driver->nama ?? '-' }}</div>
                                <div class="text-muted small font-monospace" style="font-size: 0.75rem;">{{ $a->driver->kode ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="fw-semibold text-dark" style="font-size: 0.85rem;">{{ $a->tanggal->translatedFormat('d F Y') }}</div>
                                <div class="text-muted small" style="font-size: 0.75rem;">{{ $a->tanggal->translatedFormat('l') }}</div>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size:0.75rem;">
                                    <i class="bi bi-check-circle-fill me-1"></i>HADIR
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($fotoUrl)
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <img src="{{ $fotoUrl }}" alt="Foto" class="rounded-3 shadow-xs border btn-preview-foto" style="width: 44px; height: 44px; object-fit: cover; cursor: pointer;"
                                            data-foto="{{ $fotoUrl }}"
                                            data-driver="{{ $a->driver->nama ?? '-' }}"
                                            data-kode="{{ $a->driver->kode ?? '-' }}"
                                            data-waktu="{{ $a->tanggal->translatedFormat('d F Y') }}"
                                            title="Klik untuk memperbesar foto">
                                        <button type="button" class="btn btn-sm btn-outline-primary border d-inline-flex align-items-center gap-1 rounded-pill px-2.5 py-1 btn-preview-foto shadow-xs"
                                            data-foto="{{ $fotoUrl }}"
                                            data-driver="{{ $a->driver->nama ?? '-' }}"
                                            data-kode="{{ $a->driver->kode ?? '-' }}"
                                            data-waktu="{{ $a->tanggal->translatedFormat('d F Y') }}"
                                            title="Buka Foto Ber-timestamp">
                                            <i class="bi bi-eye-fill"></i>
                                            <span style="font-size: 0.75rem;">Lihat</span>
                                        </button>
                                    </div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                @if($a->latitude && $a->longitude)
                                    <a href="https://www.google.com/maps?q={{ $a->latitude }},{{ $a->longitude }}" target="_blank" class="btn btn-sm btn-light border text-secondary d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-3 shadow-xs" title="Lihat Peta Google Maps">
                                        <i class="bi bi-geo-alt-fill text-danger"></i>
                                        <span class="font-monospace" style="font-size:0.75rem;">{{ number_format($a->latitude, 5) }}, {{ number_format($a->longitude, 5) }}</span>
                                    </a>
                                @else
                                    <span class="text-muted small"><i class="bi bi-geo"></i> Tidak ada GPS</span>
                                @endif
                                @if($a->keterangan)
                                    <div class="text-muted small mt-1 text-truncate" style="max-width: 200px; font-size: 0.72rem;" title="{{ $a->keterangan }}">
                                        <i class="bi bi-chat-left-dots me-1"></i>{{ $a->keterangan }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger border-0 p-1 d-inline-flex align-items-center justify-content-center rounded-2 btn-delete-single"
                                    data-id="{{ $a->id }}"
                                    data-driver="{{ $a->driver->nama ?? '-' }}"
                                    data-tanggal="{{ $a->tanggal->format('d/m/Y') }}"
                                    title="Hapus rekaman ini"
                                    style="width: 32px; height: 32px;">
                                    <i class="bi bi-trash3" style="font-size: 0.9rem;"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <div class="py-4">
                                    <i class="bi bi-calendar-x fs-1 text-muted opacity-50 d-block mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Belum Ada Rekaman Absensi</h6>
                                    <p class="text-muted small mb-0">Driver belum melakukan absensi, atau tidak ada data yang cocok dengan filter yang dipilih.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    @if($absensis->hasPages())
        <div class="card-footer bg-white py-3 px-4 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="text-muted small">
                Menampilkan {{ $absensis->firstItem() }} - {{ $absensis->lastItem() }} dari {{ $absensis->total() }} rekaman (Halaman {{ $absensis->currentPage() }} dari {{ $absensis->lastPage() }})
            </span>
            <div class="pagination-sm m-0">{{ $absensis->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>

<!-- Modal Preview Foto dengan Watermark Timestamp -->
<div class="modal fade" id="fotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 pb-0 px-4 pt-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary text-white p-2 rounded-3">
                        <i class="bi bi-camera-fill"></i>
                    </span>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="fotoDriverName">Nama Driver</h6>
                        <small class="text-muted" id="fotoDetailWaktu"></small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="position-relative d-inline-block rounded-4 overflow-hidden shadow-sm bg-dark" style="max-width: 100%;">
                    <img id="fotoPreview" src="" alt="Foto Absensi" class="img-fluid" style="max-height: 72vh; width: auto; object-fit: contain;">
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-3 justify-content-between">
                <span class="small text-muted"><i class="bi bi-shield-check text-success me-1"></i>Foto diverifikasi dengan timestamp langsung pada citra</span>
                <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Hapus Satuan -->
<div class="modal fade" id="deleteSingleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-body text-center pt-4">
                <div class="text-danger mb-3"><i class="bi bi-exclamation-triangle-fill" style="font-size: 2.8rem;"></i></div>
                <h6 class="fw-bold mb-1">Hapus Data Absensi?</h6>
                <p class="text-muted small mb-1" id="deleteSingleDesc" style="font-size: 0.82rem;"></p>
                <p class="text-danger small mb-3" style="font-size: 0.75rem;">Data yang dihapus otomatis menghitung ulang nilai kehadiran SPK.</p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light rounded-pill w-100" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" id="deleteSingleForm" class="w-100">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger rounded-pill w-100">Ya, Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Hapus Massal -->
<div class="modal fade" id="deleteBulkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-body text-center pt-4">
                <div class="text-danger mb-3"><i class="bi bi-trash3-fill" style="font-size: 2.8rem;"></i></div>
                <h6 class="fw-bold mb-1">Hapus <span id="bulkCountModal">0</span> Data Absensi?</h6>
                <p class="text-danger small mb-3" style="font-size: 0.75rem;">Seluruh data terpilih akan dihapus permanen.</p>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light rounded-pill w-100" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger rounded-pill w-100" id="confirmBulkDelete">Ya, Hapus Semua</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    const checkAll = document.getElementById('checkAll');
    const checkboxes = () => document.querySelectorAll('.abs-checkbox');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    const selectedCount = document.getElementById('selectedCount');
    const bulkDeleteForm = document.getElementById('bulkDeleteForm');

    function updateBulkUI() {
        const checked = document.querySelectorAll('.abs-checkbox:checked');
        selectedCount.textContent = checked.length;
        if (checked.length > 0) {
            bulkDeleteBtn.classList.remove('d-none');
            bulkDeleteBtn.classList.add('d-inline-flex');
        } else {
            bulkDeleteBtn.classList.add('d-none');
            bulkDeleteBtn.classList.remove('d-inline-flex');
        }
        const all = checkboxes();
        checkAll.checked = all.length > 0 && checked.length === all.length;
        checkAll.indeterminate = checked.length > 0 && checked.length < all.length;
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            checkboxes().forEach(cb => cb.checked = this.checked);
            updateBulkUI();
        });
    }

    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('abs-checkbox')) updateBulkUI();
    });

    if (bulkDeleteBtn) {
        bulkDeleteBtn.addEventListener('click', function() {
            document.getElementById('bulkCountModal').textContent = document.querySelectorAll('.abs-checkbox:checked').length;
            new bootstrap.Modal(document.getElementById('deleteBulkModal')).show();
        });
    }

    const confirmBulk = document.getElementById('confirmBulkDelete');
    if (confirmBulk) {
        confirmBulk.addEventListener('click', function() {
            bulkDeleteForm.submit();
        });
    }

    // Single delete
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-delete-single');
        if (!btn) return;
        e.preventDefault();
        document.getElementById('deleteSingleDesc').textContent = btn.dataset.driver + ' — ' + btn.dataset.tanggal;
        document.getElementById('deleteSingleForm').action = '/absensi/' + btn.dataset.id;
        new bootstrap.Modal(document.getElementById('deleteSingleModal')).show();
    });

    // Preview foto
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-preview-foto');
        if (!btn) return;
        e.preventDefault();
        document.getElementById('fotoPreview').src = btn.dataset.foto;
        document.getElementById('fotoDriverName').textContent = btn.dataset.driver + ' (' + btn.dataset.kode + ')';
        document.getElementById('fotoDetailWaktu').innerHTML = '<span class="badge bg-success-subtle text-success me-1">HADIR</span>' + btn.dataset.waktu;
        new bootstrap.Modal(document.getElementById('fotoModal')).show();
    });
})();
</script>
@endpush
