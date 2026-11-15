<?php
namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Criteria;
use Illuminate\Http\Request;

class CriteriaController extends Controller
{
    private const PESAN = 'Hasil perankingan lama perlu dihitung ulang di menu Perhitungan SAW.';

    public function index()
    {
        $criterias = Criteria::orderBy('kode')->get();
        return view('criterias.index', [
            'criterias'  => $criterias,
            'totalBobot' => round($criterias->sum('bobot'), 4),
        ]);
    }

    private function rules(?int $id = null): array
    {
        return [
            'kode'   => 'required|max:10|unique:criterias,kode' . ($id ? ",$id" : ''),
            'nama'   => 'required|max:255',
            'satuan' => 'nullable|max:20',
            'bobot'  => 'required|numeric|min:0|max:1',
            'tipe'   => 'required|in:benefit,cost',
        ];
    }

    public function store(Request $r)
    {
        $validated = $r->validate($this->rules());
        $criteria = Criteria::create($validated);
        ActivityLog::record('CREATE', 'Kriteria', "Menambahkan kriteria baru {$criteria->nama} ({$criteria->kode})", $validated);

        return back()->with('ok', 'Kriteria ditambahkan. Isi nilai kriteria ini untuk tiap driver di menu Data Penilaian. ' . self::PESAN);
    }

    public function update(Request $r, Criteria $criteria)
    {
        $validated = $r->validate($this->rules($criteria->id));
        $criteria->update($validated);
        ActivityLog::record('UPDATE', 'Kriteria', "Memperbarui kriteria {$criteria->nama} ({$criteria->kode})", $validated);

        return back()->with('ok', 'Kriteria diperbarui. ' . self::PESAN);
    }

    public function destroy(Criteria $criteria)
    {
        $info = ['id' => $criteria->id, 'kode' => $criteria->kode, 'nama' => $criteria->nama];
        $criteria->delete();   // nilai terkait ikut terhapus (cascade)
        ActivityLog::record('DELETE', 'Kriteria', "Menghapus kriteria {$info['nama']} ({$info['kode']})", $info);

        return back()->with('ok', 'Kriteria dihapus. ' . self::PESAN);
    }

    /** Skalakan semua bobot agar totalnya tepat 1. */
    public function normalisasi()
    {
        $criterias = Criteria::all();
        $total = $criterias->sum('bobot');
        if ($total <= 0) return back()->with('warn', 'Total bobot 0, tidak bisa dinormalisasi.');

        $count = $criterias->count();
        $runningSum = 0;
        foreach ($criterias as $index => $c) {
            if ($index === $count - 1) {
                // Elemen terakhir mengambil sisa agar total tepat 1.0000 (100%)
                $bobotBaru = round(1.0 - $runningSum, 4);
            } else {
                $bobotBaru = round($c->bobot / $total, 4);
                $runningSum += $bobotBaru;
            }
            $c->update(['bobot' => $bobotBaru]);
        }

        ActivityLog::record('UPDATE', 'Kriteria', 'Melakukan normalisasi bobot seluruh kriteria SPK');

        return back()->with('ok', 'Bobot dinormalisasi (total tepat 100%). ' . self::PESAN);
    }
}
