<?php

namespace App\Http\Controllers;

use App\Models\Kelompok;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NteKelompokBulananController extends Controller
{
    public function store(Request $request, Kelompok $kelompok): RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('nte_kelompok_bulanans', 'bulan')
                    ->where(fn (QueryBuilder $query): QueryBuilder => $query
                        ->where('kelompok_id', $kelompok->id)
                        ->where('tahun', $request->input('tahun'))),
            ],
            'tahun' => ['required', 'integer', 'between:1000,9999'],
            'nte_langsung' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'nte_tidak_langsung' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ]);

        $kelompok->nteKelompokBulanans()->create([
            ...$validated,
            'total_nte' => (float) $validated['nte_langsung'] + (float) $validated['nte_tidak_langsung'],
        ]);

        return redirect()->route('kelompok.show', $kelompok)->with('success', 'Data NTE bulanan berhasil disimpan.');
    }
}
