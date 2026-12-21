<?php

namespace App\Http\Controllers;

use App\Models\KegiatanKelompok;
use App\Models\Kelompok;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KegiatanKelompokController extends Controller
{
    private const JENIS_KEGIATAN = [
        'Pemberian Bantuan',
        'Peningkatan Kapasitas',
        'Monitoring',
        'Evaluasi',
    ];

    public function index(): View
    {
        $kelompoks = Kelompok::query()
            ->orderBy('nama_kelompok')
            ->get(['id', 'nama_kelompok']);

        $kegiatans = KegiatanKelompok::query()
            ->with('kelompok:id,nama_kelompok')
            ->latest('tanggal_kegiatan')
            ->latest('id')
            ->paginate(15);

        return view('kegiatan-kelompok.index', compact('kelompoks', 'kegiatans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kelompok_id' => ['required', 'integer', 'exists:kelompoks,id'],
            'jenis_kegiatan' => ['required', 'string', Rule::in(self::JENIS_KEGIATAN)],
            'tanggal_kegiatan' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        KegiatanKelompok::query()->create($validated);

        return redirect()->route('kegiatan-kelompok.index')->with('success', 'Kegiatan kelompok berhasil disimpan.');
    }
}
