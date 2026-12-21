<x-app-layout>
    <x-slot name="header">
        <h1 class="page-title">Detail Kelompok Binaan</h1>
        <p class="page-sub">Informasi lengkap kelompok dan lokasi tersimpan.</p>
    </x-slot>

    <x-glass-card class="mx-auto w-full max-w-4xl">
        @if (session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">ID KLP-00{{ $kelompok->id }}</p>
                <h2 class="mt-1 text-2xl font-bold text-ink-900">{{ $kelompok->nama_kelompok }}</h2>
                <p class="mt-1 text-sm text-ink-500">{{ $kelompok->kawasan?->nama_kawasan ?? '-' }}</p>
            </div>
            @if (Auth::check() && Auth::user()->isAdmin())
                <a href="{{ route('kelompok.edit', $kelompok->id) }}" class="btn-brand">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                    Edit Data
                </a>
            @endif
        </div>

        <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
            @foreach ([
                'Tahun Pembentukan' => $kelompok->tahun_pembentukan ?? '-',
                'Tahun Peningkatan Kapasitas' => $kelompok->latestActivityYear('Peningkatan Kapasitas') ?? '-',
                'Tahun Pemberian Bantuan' => $kelompok->latestActivityYear('Pemberian Bantuan') ?? '-',
                'Tahun Monitoring' => $kelompok->latestActivityYear('Monitoring') ?? $kelompok->tahun_monitoring ?? '-',
                'Status Kelompok' => $kelompok->status_kelompok ?? '-',
                'Kawasan' => $kelompok->kawasan?->nama_kawasan ?? '-',
                'Desa' => $kelompok->desa?->nama_desa ?? '-',
                'Kecamatan' => $kelompok->kecamatan ?? $kelompok->desa?->kecamatan ?? '-',
                'Kabupaten' => $kelompok->kabupaten ?? $kelompok->desa?->kabupaten ?? '-',
                'Nama Ketua' => $kelompok->nama_ketua ?? '-',
                'Nomor HP / Kontak' => $kelompok->no_hp ?? '-',
                'Jenis Usaha' => $kelompok->jenis_usaha ?? '-',
                'SK Kelompok' => $kelompok->sk_kelompok ?? '-',
                'Jumlah Anggota Laki-laki' => $kelompok->jumlah_anggota_laki_laki ?? '-',
                'Jumlah Anggota Perempuan' => $kelompok->jumlah_anggota_perempuan ?? '-',
                'Total Anggota' => $kelompok->jumlah_anggota ?? 0,
                'Jumlah Bantuan' => 'Rp '.number_format((float) $kelompok->jumlah_bantuan, 0, ',', '.'),
                'Latitude' => $kelompok->latitude !== null ? number_format((float) $kelompok->latitude, 7, '.', '') : '-',
                'Longitude' => $kelompok->longitude !== null ? number_format((float) $kelompok->longitude, 7, '.', '') : '-',
                'Catatan Kebutuhan / Hasil Monev' => $kelompok->catatan_kebutuhan_hasil_monev ?? '-',
            ] as $label => $value)
                <div @class(['bg-white px-4 py-3', 'sm:col-span-2' => $label === 'Catatan Kebutuhan / Hasil Monev'])>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-ink-500">{{ $label }}</dt>
                    <dd class="mt-1 whitespace-pre-line break-words font-semibold text-ink-800">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <x-glass-card title="NTE Bulanan Kelompok" class="mt-6">
            @if (Auth::check() && Auth::user()->isAdmin())
                <form action="{{ route('kelompok.nte-bulanan.store', $kelompok) }}" method="POST" class="grid gap-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <x-input-label for="bulan" value="Bulan" />
                        <x-select-input id="bulan" name="bulan" class="mt-1.5 block w-full" required>
                            <option value="">Pilih bulan</option>
                            @foreach ([
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                            ] as $month => $monthName)
                                <option value="{{ $month }}" @selected((int) old('bulan') === $month)>{{ $monthName }}</option>
                            @endforeach
                        </x-select-input>
                        <x-input-error :messages="$errors->get('bulan')" class="mt-1.5" />
                    </div>
                    <div>
                        <x-input-label for="tahun" value="Tahun" />
                        <x-text-input id="tahun" name="tahun" type="number" min="1000" max="9999" step="1" class="mt-1.5 block w-full" :value="old('tahun', now()->year)" required />
                        <x-input-error :messages="$errors->get('tahun')" class="mt-1.5" />
                    </div>
                    <div>
                        <x-input-label for="nte_langsung" value="NTE Langsung (Rp)" />
                        <x-text-input id="nte_langsung" name="nte_langsung" type="number" min="0" step="0.01" class="mt-1.5 block w-full" :value="old('nte_langsung')" required />
                        <x-input-error :messages="$errors->get('nte_langsung')" class="mt-1.5" />
                    </div>
                    <div>
                        <x-input-label for="nte_tidak_langsung" value="NTE Tidak Langsung (Rp)" />
                        <x-text-input id="nte_tidak_langsung" name="nte_tidak_langsung" type="number" min="0" step="0.01" class="mt-1.5 block w-full" :value="old('nte_tidak_langsung')" required />
                        <x-input-error :messages="$errors->get('nte_tidak_langsung')" class="mt-1.5" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-primary-button>Simpan NTE Bulanan</x-primary-button>
                    </div>
                </form>
            @endif

            @if ($kelompok->nteKelompokBulanans->isNotEmpty())
                <div class="mt-5 overflow-x-auto">
                    <table class="glass-table min-w-full">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 text-left">Bulan</th>
                                <th class="px-4 py-3 text-left">Tahun</th>
                                <th class="px-4 py-3 text-right">NTE Langsung</th>
                                <th class="px-4 py-3 text-right">NTE Tidak Langsung</th>
                                <th class="px-4 py-3 text-right">Total NTE</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kelompok->nteKelompokBulanans as $nteBulanan)
                                <tr>
                                    <td class="px-4 py-3">{{ ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$nteBulanan->bulan] }}</td>
                                    <td class="px-4 py-3">{{ $nteBulanan->tahun }}</td>
                                    <td class="px-4 py-3 text-right"><x-rupiah :value="$nteBulanan->nte_langsung" full /></td>
                                    <td class="px-4 py-3 text-right"><x-rupiah :value="$nteBulanan->nte_tidak_langsung" full /></td>
                                    <td class="px-4 py-3 text-right font-semibold"><x-rupiah :value="$nteBulanan->total_nte" full /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-4 text-sm text-ink-500">Belum ada data NTE bulanan.</p>
            @endif
        </x-glass-card>

        <div class="mt-6 flex justify-between">
            <a href="{{ route('kelompok.index') }}" class="btn-ghost">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Kembali
            </a>
            @if ($kelompok->latitude !== null && $kelompok->longitude !== null)
                <a href="{{ route('kelompok.map') }}" class="btn-brand">
                    <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                    Lihat di Peta
                </a>
            @endif
        </div>
    </x-glass-card>
</x-app-layout>
