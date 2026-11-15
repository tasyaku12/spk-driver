<?php

namespace App\Observers;

use App\Models\Absensi;
use App\Models\Criteria;
use App\Models\Nilai;

class AbsensiObserver
{
    public function created(Absensi $absensi): void
    {
        $this->syncNilaiAbsensi($absensi);
    }

    public function deleted(Absensi $absensi): void
    {
        $this->syncNilaiAbsensi($absensi);
    }

    /**
     * Hitung ulang jumlah hari hadir driver pada bulan yang bersangkutan (distinct tanggal masuk),
     * lalu simpan otomatis ke tabel nilais sebagai nilai kriteria absensi.
     */
    private function syncNilaiAbsensi(Absensi $absensi): void
    {
        $criteria = Criteria::where('kode', 'C_ABS')->first();

        // Jika kriteria absensi belum dibuat, buatkan otomatis
        if (!$criteria) {
            $criteria = Criteria::create([
                'kode'   => 'C_ABS',
                'nama'   => 'Kehadiran (Absensi)',
                'satuan' => 'hari',
                'bobot'  => 0.15,
                'tipe'   => 'benefit',
            ]);
        }

        $periode = $absensi->tanggal->format('Y-m');

        // Hitung total hari hadir dalam bulan berjalan (distinct tanggal dengan status masuk)
        $jumlahHadir = Absensi::where('driver_id', $absensi->driver_id)
            ->where('tipe', 'masuk')
            ->whereYear('tanggal', $absensi->tanggal->year)
            ->whereMonth('tanggal', $absensi->tanggal->month)
            ->distinct()
            ->count('tanggal');

        Nilai::updateOrCreate(
            [
                'driver_id'   => $absensi->driver_id,
                'criteria_id' => $criteria->id,
                'periode'     => $periode,
            ],
            ['nilai' => $jumlahHadir]
        );
    }
}
