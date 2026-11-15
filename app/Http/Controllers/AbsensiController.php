<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Absensi;
use App\Models\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AbsensiController extends Controller
{
    public function index(Request $r)
    {
        $q       = trim((string) $r->query('q'));
        $bulan   = $r->query('bulan', now()->format('Y-m'));
        $tanggal = $r->query('tanggal');

        $query = Absensi::with('driver')->orderBy('tanggal', 'desc')->orderBy('waktu', 'desc');

        // Filter bulan (Y-m)
        if ($bulan) {
            $parts = explode('-', $bulan);
            if (count($parts) === 2) {
                [$y, $m] = $parts;
                $query->whereYear('tanggal', $y)->whereMonth('tanggal', $m);
            }
        }

        // Filter tanggal spesifik
        if ($tanggal) {
            $query->where('tanggal', $tanggal);
        }

        // Search nama/kode driver
        if ($q) {
            $query->whereHas('driver', function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")
                  ->orWhere('kode', 'like', "%{$q}%");
            });
        }

        $absensis = $query->paginate(20)->withQueryString();

        // Statistik
        $today = now()->toDateString();
        $totalDrivers = Driver::count();
        $absenHariIni = Absensi::where('tanggal', $today)->distinct('driver_id')->count('driver_id');
        $belumAbsen   = max(0, $totalDrivers - $absenHariIni);
        $totalBulanIni = Absensi::when($bulan, function ($qb) use ($bulan) {
            $parts = explode('-', $bulan);
            if (count($parts) === 2) {
                [$y, $m] = $parts;
                $qb->whereYear('tanggal', $y)->whereMonth('tanggal', $m);
            }
        })->count();

        return view('absensi.index', [
            'absensis'      => $absensis,
            'q'             => $q,
            'bulan'         => $bulan,
            'tanggal'       => $tanggal,
            'totalDrivers'  => $totalDrivers,
            'absenHariIni'  => $absenHariIni,
            'belumAbsen'    => $belumAbsen,
            'totalBulanIni' => $totalBulanIni,
        ]);
    }

    public function destroy(Absensi $absensi)
    {
        $driverNama = $absensi->driver->nama ?? 'Driver';
        $driverKode = $absensi->driver->kode ?? '-';
        $tanggal    = $absensi->tanggal->format('d/m/Y');

        if ($absensi->foto && Storage::disk('public')->exists($absensi->foto)) {
            Storage::disk('public')->delete($absensi->foto);
        }

        $absensi->delete();

        ActivityLog::record('DELETE', 'Absensi', "Menghapus data absensi {$driverNama} ({$driverKode}) tanggal {$tanggal}", [
            'driver'  => $driverNama,
            'kode'    => $driverKode,
            'tanggal' => $tanggal,
        ]);

        return back()->with('ok', 'Data absensi berhasil dihapus.');
    }

    public function bulkDelete(Request $r)
    {
        $r->validate([
            'ids'   => 'required|array',
            'ids.*' => 'integer',
        ]);

        $absensis = Absensi::whereIn('id', $r->ids)->get();
        foreach ($absensis as $a) {
            if ($a->foto && Storage::disk('public')->exists($a->foto)) {
                Storage::disk('public')->delete($a->foto);
            }
            $a->delete();
        }

        ActivityLog::record('DELETE', 'Absensi', 'Menghapus ' . count($r->ids) . ' data rekaman absensi driver secara massal', [
            'total_dihapus' => count($r->ids),
        ]);

        return back()->with('ok', count($r->ids) . ' data absensi berhasil dihapus.');
    }
}
