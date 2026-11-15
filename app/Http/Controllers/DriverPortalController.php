<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Absensi;
use App\Models\Hasil;
use App\Models\Nilai;
use App\Services\SawService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DriverPortalController extends Controller
{
    public function dashboard(Request $request, SawService $saw)
    {
        $user = $request->user() ?? auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $driver = $user->driver;
        if (!$driver) {
            return view('driver.no_driver', ['user' => $user]);
        }

        $periods = Hasil::select('periode')->distinct()->orderBy('periode', 'desc')->pluck('periode');
        if ($periods->isEmpty()) {
            $periods = collect([now()->format('Y-m')]);
        }
        $periode = $request->query('periode', $periods->first() ?? now()->format('Y-m'));

        $hasilDriver = Hasil::where('driver_id', $driver->id)->where('periode', $periode)->first();

        // Pastikan seluruh kriteria yang ada di sistem ditampilkan secara lengkap (6 aspek)
        $allCriterias = \App\Models\Criteria::orderBy('kode')->get();
        $existingNilais = Nilai::with('criteria')->where('driver_id', $driver->id)->where('periode', $periode)->get()->keyBy('criteria_id');

        $nilais = $allCriterias->map(function ($c) use ($existingNilais, $driver, $periode) {
            if ($existingNilais->has($c->id)) {
                return $existingNilais->get($c->id);
            }
            // Jika kriteria absensi belum ada di tabel nilais untuk periode ini, hitung dari rekaman absensi
            $val = 0;
            if ($c->kode === 'C_ABS') {
                $val = Absensi::where('driver_id', $driver->id)
                    ->where('tipe', 'masuk')
                    ->where('tanggal', 'like', "$periode%")
                    ->distinct()
                    ->count('tanggal');
            }
            $dummy = new Nilai([
                'driver_id'   => $driver->id,
                'criteria_id' => $c->id,
                'periode'     => $periode,
                'nilai'       => $val,
            ]);
            $dummy->setRelation('criteria', $c);
            return $dummy;
        });

        $totalEvaluasi = Hasil::where('periode', $periode)->count();

        $top3 = Hasil::with('driver')->where('periode', $periode)->orderBy('ranking')->take(3)->get();
        $riwayat = Hasil::where('driver_id', $driver->id)->orderBy('periode', 'desc')->get();
        $rincian = $hasilDriver ? $saw->rincianDriver($driver->id, $periode) : null;
        $tren = $riwayat->sortBy('periode')->values();

        // Cek apakah driver sudah absen hari ini
        $sudahAbsenHariIni = Absensi::where('driver_id', $driver->id)
            ->where('tanggal', now()->toDateString())
            ->exists();

        return view('driver.dashboard', compact(
            'user',
            'driver',
            'periods',
            'periode',
            'hasilDriver',
            'nilais',
            'totalEvaluasi',
            'top3',
            'riwayat',
            'rincian',
            'tren',
            'sudahAbsenHariIni'
        ));
    }

    public function absensi(Request $request)
    {
        $user = $request->user() ?? auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $driver = $user->driver;
        if (!$driver) {
            return view('driver.no_driver', ['user' => $user]);
        }

        $today = now()->toDateString();
        $bulanDipilih = $request->query('bulan', now()->format('Y-m'));

        // Cek apakah hari ini driver sudah absen
        $absenHariIni = Absensi::where('driver_id', $driver->id)
            ->where('tanggal', $today)
            ->first();

        // Riwayat absensi pada bulan yang dipilih
        $riwayatQuery = Absensi::where('driver_id', $driver->id);
        if ($bulanDipilih) {
            $parts = explode('-', $bulanDipilih);
            if (count($parts) === 2) {
                $riwayatQuery->whereYear('tanggal', $parts[0])
                             ->whereMonth('tanggal', $parts[1]);
            }
        }
        $riwayat = $riwayatQuery->orderBy('tanggal', 'desc')->get();

        // Rekap statistik kehadiran
        $totalHadirBulanIni = $riwayat->count();
        $totalHariKerja = now()->daysInMonth;

        return view('driver.absensi', compact(
            'user',
            'driver',
            'absenHariIni',
            'riwayat',
            'bulanDipilih',
            'totalHadirBulanIni',
            'totalHariKerja'
        ));
    }

    public function storeAbsensi(Request $request)
    {
        $user = $request->user() ?? auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $driver = $user->driver;
        if (!$driver) {
            return back()->with('warn', 'Akun Anda belum terhubung ke data driver.');
        }

        $request->validate([
            'foto'       => 'required|string',
            'latitude'   => 'nullable|numeric',
            'longitude'  => 'nullable|numeric',
            'keterangan' => 'nullable|string|max:500',
        ]);

        $today = now()->toDateString();

        // Satu driver hanya absen 1 kali per hari (Absen Hadir)
        if (Absensi::where('driver_id', $driver->id)->where('tanggal', $today)->exists()) {
            return back()->with('warn', 'Anda sudah melakukan absensi masuk/hadir hari ini.');
        }

        // Simpan foto dari base64
        $imageData = $request->foto;
        $imageData = preg_replace('#^data:image/\w+;base64,#i', '', $imageData);
        $imageData = str_replace(' ', '+', $imageData);
        $imageBinary = base64_decode($imageData);

        if (!$imageBinary) {
            return back()->with('warn', 'Format foto tidak valid. Silakan coba ambil foto ulang.');
        }

        $filename = 'absensi/' . $driver->kode . '_' . $today . '_' . time() . '.jpg';
        Storage::disk('public')->put($filename, $imageBinary);

        Absensi::create([
            'driver_id'   => $driver->id,
            'tipe'        => 'masuk',
            'tanggal'     => $today,
            'waktu'       => now()->format('H:i:s'),
            'foto'        => $filename,
            'latitude'    => $request->latitude,
            'longitude'   => $request->longitude,
            'keterangan'  => $request->keterangan,
        ]);

        ActivityLog::record('CREATE', 'Absensi', "Driver {$driver->nama} ({$driver->kode}) mengirim foto absensi kehadiran via ponsel", [
            'driver'  => $driver->nama,
            'kode'    => $driver->kode,
            'tanggal' => $today,
            'waktu'   => now()->format('H:i:s'),
            'lat'     => $request->latitude,
            'lng'     => $request->longitude,
        ], $user);

        return back()->with('ok', 'Absensi berhasil dikirim! Status Anda hari ini: Hadir.');
    }

    public function leaderboard(Request $request)
    {
        $user = $request->user() ?? auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $driver = $user->driver;
        $periods = Hasil::select('periode')->distinct()->orderBy('periode', 'desc')->pluck('periode');
        if ($periods->isEmpty()) {
            $periods = collect([now()->format('Y-m')]);
        }
        $periode = $request->query('periode', $periods->first() ?? now()->format('Y-m'));

        $rankings = Hasil::with('driver')->where('periode', $periode)->orderBy('ranking')->get();

        return view('driver.leaderboard', compact('user', 'driver', 'periods', 'periode', 'rankings'));
    }

    public function profile(Request $request)
    {
        $user = $request->user() ?? auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $driver = $user->driver;

        return view('driver.profile', compact('user', 'driver'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user() ?? auth()->user();

        $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'no_hp'   => ['nullable', 'string', 'max:20'],
            'wilayah' => ['nullable', 'string', 'max:100'],
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        if ($request->filled('no_hp')) {
            $user->no_hp = $request->no_hp;
        }
        $user->save();

        if ($user->driver) {
            $user->driver->nama = $request->name;
            if ($request->filled('no_hp')) {
                $user->driver->no_hp = $request->no_hp;
            }
            if ($request->filled('wilayah')) {
                $user->driver->wilayah = $request->wilayah;
            }
            $user->driver->save();
        }

        ActivityLog::record('UPDATE', 'Profil', "Pengguna {$user->name} memperbarui data profil akun", [
            'name'  => $user->name,
            'email' => $user->email,
        ], $user);

        return back()->with('ok', 'Data profil Anda berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user() ?? auth()->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini yang Anda masukkan tidak sesuai.']);
        }

        $user->password = \Illuminate\Support\Facades\Hash::make($request->password);
        $user->save();

        ActivityLog::record('UPDATE', 'Profil', "Pengguna {$user->name} memperbarui password akun", null, $user);

        return back()->with('ok', 'Password akun Anda berhasil diperbarui.');
    }

    public function pdf(Request $request, SawService $saw)
    {
        $user = $request->user() ?? auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $driver = $user->driver;
        if (!$driver) {
            return back()->with('warn', 'Akun Anda belum terhubung ke data driver.');
        }

        $periode = $request->query('periode', now()->format('Y-m'));
        $hasilDriver = Hasil::where('driver_id', $driver->id)->where('periode', $periode)->first();
        if (!$hasilDriver) {
            return back()->with('warn', 'Belum ada hasil perhitungan untuk periode ini.');
        }

        $totalEvaluasi = Hasil::where('periode', $periode)->count();
        $rincian = $saw->rincianDriver($driver->id, $periode);
        $riwayat = Hasil::where('driver_id', $driver->id)->orderBy('periode', 'desc')->get();

        return Pdf::loadView('driver.pdf', [
            'driver'        => $driver,
            'periode'       => $periode,
            'hasilDriver'   => $hasilDriver,
            'totalEvaluasi' => $totalEvaluasi,
            'rincian'       => $rincian,
            'riwayat'       => $riwayat,
        ])->setPaper('a4')->download('kinerja-'.$driver->kode.'-'.$periode.'.pdf');
    }
}
