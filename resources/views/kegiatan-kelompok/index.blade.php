<x-app-layout>
    <x-slot name="header">
        <h1 class="page-title">Kegiatan Kelompok</h1>
        <p class="page-sub">Catat kegiatan pemberdayaan untuk kelompok yang sudah terdaftar.</p>
    </x-slot>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex flex-col gap-4">
        <x-glass-card title="Catat Kegiatan Kelompok">
            <form action="{{ route('kegiatan-kelompok.store') }}" method="POST" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <x-input-label for="kelompok_id" value="Kelompok" />
                    <x-select-input id="kelompok_id" name="kelompok_id" class="mt-1.5 block w-full" required>
                        <option value="">Pilih kelompok terdaftar</option>
                        @foreach ($kelompoks as $kelompok)
                            <option value="{{ $kelompok->id }}" @selected((int) old('kelompok_id') === $kelompok->id)>
                                {{ $kelompok->nama_kelompok }}
                            </option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('kelompok_id')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="jenis_kegiatan" value="Jenis Kegiatan" />
                    <x-select-input id="jenis_kegiatan" name="jenis_kegiatan" class="mt-1.5 block w-full" required>
                        <option value="">Pilih jenis kegiatan</option>
                        @foreach (['Pemberian Bantuan', 'Peningkatan Kapasitas', 'Monitoring', 'Evaluasi'] as $jenisKegiatan)
                            <option value="{{ $jenisKegiatan }}" @selected(old('jenis_kegiatan') === $jenisKegiatan)>
                                {{ $jenisKegiatan }}
                            </option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('jenis_kegiatan')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="tanggal_kegiatan" value="Tanggal Kegiatan" />
                    <x-text-input id="tanggal_kegiatan" name="tanggal_kegiatan" type="date" class="mt-1.5 block w-full"
                                  :value="old('tanggal_kegiatan', today()->toDateString())" required />
                    <x-input-error :messages="$errors->get('tanggal_kegiatan')" class="mt-1.5" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="keterangan" value="Keterangan (Opsional)" />
                    <textarea id="keterangan" name="keterangan" rows="3" maxlength="5000" class="field mt-1.5 block w-full"
                              placeholder="Catatan singkat pelaksanaan kegiatan">{{ old('keterangan') }}</textarea>
                    <x-input-error :messages="$errors->get('keterangan')" class="mt-1.5" />
                </div>

                <div class="sm:col-span-2">
                    <x-primary-button>Simpan Kegiatan</x-primary-button>
                </div>
            </form>
        </x-glass-card>

        <x-glass-card>
            <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="card-title">Riwayat Kegiatan</h2>
                <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center">
                    <a href="{{ route('kegiatan-kelompok.export', ['format' => 'csv']) }}"
                       class="btn-ghost min-h-11 justify-center whitespace-nowrap px-3 text-xs"
                       aria-label="Unduh riwayat kegiatan dalam format CSV">
                        <i class="fa-solid fa-file-csv text-emerald-700" aria-hidden="true"></i>
                        Unduh CSV
                    </a>
                    <a href="{{ route('kegiatan-kelompok.export', ['format' => 'xlsx']) }}"
                       class="btn-ghost min-h-11 justify-center whitespace-nowrap px-3 text-xs"
                       aria-label="Unduh riwayat kegiatan dalam format Excel">
                        <i class="fa-solid fa-file-excel text-emerald-700" aria-hidden="true"></i>
                        Unduh Excel
                    </a>
                </div>
            </header>

            <div class="overflow-x-auto">
                <table class="glass-table min-w-full">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Nama Kelompok</th>
                            <th class="px-4 py-3 text-left">Jenis Kegiatan</th>
                            <th class="px-4 py-3 text-left">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kegiatans as $kegiatan)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">{{ $kegiatan->tanggal_kegiatan->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">{{ $kegiatan->kelompok->nama_kelompok }}</td>
                                <td class="px-4 py-3">{{ $kegiatan->jenis_kegiatan }}</td>
                                <td class="px-4 py-3">{{ $kegiatan->keterangan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">Belum ada kegiatan kelompok yang tercatat.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($kegiatans->hasPages())
                <div class="mt-4">{{ $kegiatans->links() }}</div>
            @endif
        </x-glass-card>
    </div>
</x-app-layout>
