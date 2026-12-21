@php
    // ---- Ringkasan angka (semua dihitung dari data yang sudah dikirim controller) ----
    $showMonetaryValues = ! request()->routeIs('visualisasi');
    $targetNte = 1_575_000_000; // Target NTE: Rp 1,575 M
    $totalNte = (float) ($totalNte ?? 0);
    $capaian = $totalNte > 0 ? round($totalNte / $targetNte * 100, 1) : 0;

    $nteKawasan = $kawasans->filter(fn ($k) => $k->nte);
    $tahunNte = $nteKawasan->first()?->nte?->tahun;
    $urutNte = $nteKawasan->sortByDesc(fn ($k) => (float) $k->nte->total_nte)->values();
    $kawasanTeratas = $urutNte->take(4);
    $topDelapan = $urutNte->take(8);

    $totalLangsung = (float) $nteKawasan->sum(fn ($k) => $k->nte->nte_langsung);
    $porsiLangsung = $totalNte > 0 ? round($totalLangsung / $totalNte * 100, 1) : 0;

    // ---- Bantuan per jenis usaha (4 teratas + lainnya) ----
    $perUsaha = $kelompoks
        ->groupBy(fn ($k) => $k->jenis_usaha ?: 'Lainnya')
        ->map(fn ($grup) => $showMonetaryValues
            ? (float) $grup->sum('jumlah_bantuan')
            : $grup->count())
        ->sortDesc();
    $usahaTampil = $perUsaha->take(4);
    if (($sisa = $perUsaha->slice(4)->sum()) > 0) {
        $usahaTampil->put('Lainnya', ($usahaTampil['Lainnya'] ?? 0) + $sisa);
    }
    $totalUsaha = $usahaTampil->sum();
    $persen = fn ($nilai, $total) => number_format($total > 0 ? $nilai / $total * 100 : 0, 1, ',', '.');
    $palet = ['#0f8f84', '#35bfae', '#7fb4f0', '#a9cdf5', '#d3e6fb'];

    $nadaAvatar = ['teal', 'blue', 'purple', 'green', 'amber'];
    $nadaFungsi = ['CA' => 'teal', 'SM' => 'blue', 'TWA' => 'green', 'TB' => 'purple'];
    $persentaseNteByKawasan = $analisisNte->keyBy('nama_kawasan');

    // ---- Data grafik (dibaca oleh resources/js/dashboard.js) ----
    $kumulatif = 0;
    $clusterData = $clusterData ?? App\Http\Controllers\DashboardController::buildKawasanClusterData($kawasans, (float) $totalNte);

    $charts = [
        'nte' => [
            'labels' => $urutNte->pluck('nama_kawasan'),
            'each' => $urutNte->map(fn ($k) => $showMonetaryValues
                ? round($k->nte->total_nte / 1e6, 1)
                : ($totalNte > 0 ? round($k->nte->total_nte / $totalNte * 100, 1) : 0)),
            'values' => $urutNte->map(function ($k) use (&$kumulatif, $showMonetaryValues, $totalNte) {
                $kumulatif += $showMonetaryValues
                    ? $k->nte->total_nte / 1e6
                    : ($totalNte > 0 ? $k->nte->total_nte / $totalNte * 100 : 0);

                return round($kumulatif, 1);
            }),
        ],
        'usaha' => [
            'labels' => $usahaTampil->keys(),
            'values' => $usahaTampil->values(),
            'colors' => array_slice($palet, 0, $usahaTampil->count()),
        ],
        'split' => [
            'labels' => $topDelapan->pluck('nama_kawasan'),
            'langsung' => $topDelapan->map(fn ($k) => $showMonetaryValues
                ? round($k->nte->nte_langsung / 1e6, 1)
                : ($k->nte->total_nte > 0 ? round($k->nte->nte_langsung / $k->nte->total_nte * 100, 1) : 0)),
            'tidakLangsung' => $topDelapan->map(fn ($k) => $showMonetaryValues
                ? round($k->nte->nte_tidak_langsung / 1e6, 1)
                : ($k->nte->total_nte > 0 ? round($k->nte->nte_tidak_langsung / $k->nte->total_nte * 100, 1) : 0)),
        ],
        'cluster' => $clusterData,
        'showMonetaryValues' => $showMonetaryValues,
    ];
    $charts['cluster'] = $clusterAnalysis;
    if (! $showMonetaryValues && $clusterAnalysis['status'] === 'ok') {
        $charts['cluster']['points'] = collect($clusterAnalysis['points'])
            ->map(fn (array $point) => array_merge($point, [
                'x' => $totalNte > 0 ? round($point['x'] / ($totalNte / 1_000_000) * 100, 1) : 0,
            ]))
            ->values();
        $charts['cluster']['clusters'] = collect($clusterAnalysis['clusters'])
            ->map(function (array $cluster): array {
                unset($cluster['mean_nte_million']);

                return $cluster;
            })
            ->values();
    }

    $sidebarPage = match (true) {
        request()->routeIs('kelompok.index') => 'groups',
        request()->routeIs('kawasan.index') => 'areas',
        default => 'dashboard',
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        @if ($sidebarPage === 'groups')
            <h1 class="page-title">Kelompok Binaan</h1>
            <p class="page-sub">Kelompok masyarakat di sekitar kawasan konservasi BKSDA Sulteng.</p>
        @elseif ($sidebarPage === 'areas')
            <h1 class="page-title">Kawasan &amp; NTE</h1>
            <p class="page-sub">Analisis nilai transaksi ekonomi kawasan konservasi.</p>
        @endif
    </x-slot>

    <div class="flex flex-col gap-4">
        @if ($sidebarPage === 'dashboard')
        <section class="relative isolate overflow-hidden rounded-3xl border border-brand-100/70 bg-gradient-to-r from-brand-800 via-brand-700 to-[#6dbba1] px-5 py-6 text-white shadow-lg sm:px-7 sm:py-7">
            <div class="absolute -right-16 -top-20 size-64 rounded-full border-[34px] border-white/10" aria-hidden="true"></div>
            <div class="absolute bottom-[-70px] right-32 size-44 rounded-full bg-emerald-300/20 blur-sm" aria-hidden="true"></div>
            <div class="relative z-10 grid items-center gap-6 lg:grid-cols-[minmax(0,1fr)_280px]">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="grid size-9 place-items-center rounded-full border border-white/20 bg-white/10 text-white lg:hidden"
                                @click="sidebar = true" aria-label="Buka menu">
                            <i class="fa-solid fa-bars" aria-hidden="true"></i>
                        </button>
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-white/90">
                            <i class="fa-solid fa-seedling" aria-hidden="true"></i>
                            Pemberdayaan Masyarakat BKSDA Sulawesi Tengah
                        </span>
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-100/20 bg-emerald-950/15 px-3 py-1.5 text-xs font-semibold text-white/90">
                            <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                            Tahun Anggaran 2026
                        </span>
                    </div>
                    <h2 class="mt-4 max-w-2xl text-2xl font-bold leading-tight sm:text-3xl">
                        Pendampingan kelompok binaan untuk ekonomi masyarakat yang lestari
                    </h2>
                    <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/80">
                        Pantau kawasan konservasi, dukung kegiatan penyuluhan, dan kelola data kelompok binaan di sekitar habitat dan area konservasi.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('kelompok.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-brand-800 shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-50">
                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                            Kelompok Binaan
                        </a>
                        @if (Auth::check() && Auth::user()->isAdmin())
                            <a href="{{ route('kelompok.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                Tambah Kelompok
                            </a>
                        @else
                            <a href="https://bit.ly/Bantuanbksdasulteng2026" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20">
                                <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                                Isi Data Bantuan
                            </a>
                        @endif
                    </div>
                </div>
                <div x-data="{
                        clock: '',
                        date: '',
                        greeting: '',
                        updateClock() {
                            const now = new Date();
                            const hour = now.getHours();
                            this.greeting = hour < 11 ? 'Selamat Pagi' : hour < 15 ? 'Selamat Siang' : hour < 18 ? 'Selamat Sore' : 'Selamat Malam';
                            this.clock = new Intl.DateTimeFormat('id-ID', {
                                hour: '2-digit',
                                minute: '2-digit',
                                second: '2-digit',
                                hour12: false
                            }).format(now).replaceAll(':', '.');
                            this.date = new Intl.DateTimeFormat('id-ID', {
                                weekday: 'long',
                                day: 'numeric',
                                month: 'long',
                                year: 'numeric'
                            }).format(now);
                        }
                    }"
                    x-init="updateClock(); setInterval(() => updateClock(), 1000)"
                    class="relative flex h-full min-h-[300px] items-start justify-center sm:min-h-[260px] lg:min-h-[220px] lg:justify-end"
                    aria-label="Sapaan dan waktu akun">
                    <div class="relative z-20 w-full max-w-[280px] text-center text-white lg:text-right">
                        <div class="flex items-center justify-center gap-2 lg:justify-end">
                            <p class="text-sm font-semibold text-white/95">
                                <span x-text="greeting"></span>, {{ Auth::check() ? Auth::user()->name : 'Pengunjung' }}
                            </p>
                            <span class="rounded-full border border-white/25 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white">
                                {{ Auth::check() ? (Auth::user()->isAdmin() ? 'Admin' : 'Penyuluh') : 'Publik' }}
                            </span>
                        </div>
                        <p class="mt-2 text-xs font-medium text-white/75" x-text="date"></p>
                        <p class="mt-2 text-4xl font-extrabold tabular-nums tracking-[0.08em] text-white" x-text="clock"></p>
                    </div>
                    <img src="{{ asset('images/bksda-kolaborasi-dashboard.svg') }}"
                         alt="Petugas BKSDA berkolaborasi melihat peta kawasan konservasi dan grafik pemantauan"
                         class="pointer-events-none absolute bottom-[-10px] right-1/2 z-10 w-[min(390px,96vw)] translate-x-1/2 select-none sm:bottom-[-14px] sm:right-[-8px] sm:w-[380px] sm:translate-x-0 lg:bottom-[-18px] lg:right-[-24px] lg:w-[440px]"
                         width="760" height="440" loading="eager">
                </div>
            </div>
        </section>

        <!-- Kartu statistik -->
        <div class="grid items-stretch gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @if ($showMonetaryValues)
                <x-stat-card icon="wallet" tone="teal" label="Total Nilai Ekonomi (NTE)" :chip="number_format($capaian, 1, ',', '.').'%'" note="dari target Rp 1,575 M">
                    <x-rupiah :value="$totalNte" />
                </x-stat-card>
            @else
                <x-stat-card icon="chart-line" tone="teal" label="Kawasan dengan data NTE" note="Tersedia untuk analisis">
                    {{ $jumlahKawasan ?? 0 }} Wilayah
                </x-stat-card>
            @endif

            <x-stat-card icon="mountain-sun" tone="green" label="Kawasan Konservasi" note="CA, SM, TB & TWA">
                {{ $jumlahKawasan ?? 0 }} Wilayah
            </x-stat-card>

            <x-stat-card icon="users" tone="purple" label="Kelompok Binaan" note="Aktif terverifikasi">
                {{ $jumlahKelompok ?? 0 }} Kelompok
            </x-stat-card>

            @if ($showMonetaryValues)
                <x-stat-card icon="hand-holding-dollar" tone="blue" label="Total Penyaluran Bantuan" note="Fasilitas & pemberdayaan">
                    <x-rupiah :value="$totalBantuan ?? 0" />
                </x-stat-card>
            @else
                <x-stat-card icon="hand-holding-heart" tone="blue" label="Kelompok dengan Bantuan" note="Kelompok penerima tercatat">
                    {{ $kelompoks->filter(fn ($kelompok) => (float) $kelompok->jumlah_bantuan > 0)->count() }} Kelompok
                </x-stat-card>
            @endif
        </div>

        <x-glass-card title="Tahapan Data Mining" class="scroll-mt-6">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-brand-100 bg-brand-50/60 p-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">01. Preprocessing</p>
                    <p class="text-sm text-slate-700">Pembersihan dan penyusunan data NTE, kawasan, dan kelompok agar siap dianalisis secara konsisten.</p>
                </div>
                <div class="rounded-2xl border border-amber-100 bg-amber-50/60 p-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">02. Clustering</p>
                    <p class="text-sm text-slate-700">Pengelompokan kawasan konservasi berdasarkan kontribusi NTE dan karakteristik jumlah desa penyangga.</p>
                </div>
                <div class="rounded-2xl border border-sky-100 bg-sky-50/60 p-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-sky-700">03. Evaluasi</p>
                    <p class="text-sm text-slate-700">Interpretasi hasil analisis untuk menilai pola wilayah, kontribusi, dan prioritas pemberdayaan masyarakat.</p>
                </div>
                <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">04. Insight</p>
                    <p class="text-sm text-slate-700">Hasil visualisasi ini menjadi dasar laporan kerja praktek dan strategi pengelolaan data berbasis bukti.</p>
                </div>
            </div>
        </x-glass-card>

        <x-glass-card title="Insight Utama Hasil Analisis Data Mining">
            <div class="grid gap-3 md:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4">
                    <p class="text-xs uppercase tracking-[0.18em] text-slate-500">Prioritas utama</p>
                    <p class="mt-2 text-lg font-bold text-slate-800">{{ $topKawasan->first()['nama_kawasan'] ?? '-' }}</p>
                    <p class="mt-1 text-sm text-slate-600">Kontribusi tertinggi terhadap total NTE: {{ number_format($topKawasan->first()['persentase'] ?? 0, 2, ',', '.') }}%</p>
                </div>
                <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-4">
                    <p class="text-xs uppercase tracking-[0.18em] text-amber-700">Cluster dominan</p>
                    <p class="mt-2 text-lg font-bold text-amber-800">{{ $clusterSummary->sortDesc()->keys()->first() ?? 'Sedang' }}</p>
                    <p class="mt-1 text-sm text-slate-600">Jumlah kawasan: {{ $clusterSummary->sortDesc()->values()->first() ?? 0 }} kawasan</p>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4">
                    <p class="text-xs uppercase tracking-[0.18em] text-emerald-700">Total data terolah</p>
                    <p class="mt-2 text-lg font-bold text-emerald-800">{{ $jumlahKawasan ?? 0 }} kawasan</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $jumlahKelompok ?? 0 }} kelompok binaan dan {{ $kelompoks->sum('jumlah_anggota') ?? 0 }} anggota tercatat.</p>
                </div>
            </div>
        </x-glass-card>

        <!-- Baris 1: sebaran NTE, bantuan per usaha, kelompok terbaru -->
        <div class="grid gap-4 lg:grid-cols-2 xl:grid-cols-[1.7fr_1fr_1.1fr]">
            <x-glass-card :title="$showMonetaryValues ? 'Akumulasi NTE per Kawasan' : 'Sebaran Data NTE per Kawasan'" class="lg:col-span-2 xl:col-span-1">
                <x-slot name="action">
                    @if ($tahunNte)<span class="card-pill">Tahun {{ $tahunNte }}</span>@endif
                </x-slot>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($showMonetaryValues)
                        <p class="big-number"><x-rupiah :value="$totalNte" /></p>
                    @else
                        <p class="big-number">{{ $nteKawasan->count() }} kawasan</p>
                    @endif
                    @if ($showMonetaryValues)
                        <span class="chip chip-up"><i class="fa-solid fa-arrow-up text-[9px]" aria-hidden="true"></i>{{ number_format($capaian, 1, ',', '.') }}%</span>
                    @endif
                    <span class="text-xs text-ink-500">
                        {{ $showMonetaryValues ? 'dari target Rp 1,575 M' : 'data NTE tersedia untuk analisis' }}
                    </span>
                </div>
                @if ($showMonetaryValues && ($nteSummary?->nte_langsung_belum_teralokasi ?? 0) > 0)
                    <p class="mt-2 text-xs text-ink-500">
                        Selisih NTE langsung yang belum teralokasi ke kawasan:
                        <strong><x-rupiah :value="$nteSummary->nte_langsung_belum_teralokasi" full /></strong>
                    </p>
                @endif

                <div class="relative mt-4 h-60">
                    <canvas id="chart-nte" role="img" aria-label="Grafik area akumulasi NTE per kawasan konservasi, diurutkan dari NTE terbesar"></canvas>
                </div>
            </x-glass-card>

            <x-glass-card :title="$showMonetaryValues ? 'Bantuan per Jenis Usaha' : 'Kelompok per Jenis Usaha'">
                @if ($usahaTampil->isEmpty())
                    <div class="empty-state">
                        <i class="fa-solid fa-chart-pie text-2xl text-ink-400" aria-hidden="true"></i>
                        {{ $showMonetaryValues ? 'Belum ada data bantuan.' : 'Belum ada kelompok yang terdaftar.' }}
                    </div>
                @else
                    <div class="relative mx-auto size-44">
                        <canvas id="chart-usaha" role="img" aria-label="Grafik donat bantuan per jenis usaha"></canvas>
                        <div class="pointer-events-none absolute inset-0 grid place-content-center text-center">
                            <p class="text-xs text-ink-500">{{ $showMonetaryValues ? 'Total bantuan' : 'Total kelompok' }}</p>
                            <p class="text-base font-bold">
                                @if ($showMonetaryValues)
                                    <x-rupiah :value="$totalUsaha" />
                                @else
                                    {{ $kelompoks->count() }} kelompok
                                @endif
                            </p>
                        </div>
                    </div>

                    <ul class="mt-5 space-y-2.5">
                        @foreach ($usahaTampil as $nama => $nilai)
                            <li class="flex items-center gap-2 text-xs">
                                <span class="legend-dot" style="background-color: {{ $palet[$loop->index] }}"></span>
                                <span class="min-w-0 flex-1 truncate text-ink-700" title="{{ $nama }}">{{ $nama }}</span>
                                <span class="font-semibold">
                                    @if ($showMonetaryValues)
                                        <x-rupiah :value="$nilai" />
                                    @else
                                        {{ $nilai }} kelompok
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-glass-card>

            <x-glass-card title="Kelompok Terbaru">
                <x-slot name="action"><a href="{{ route('kelompok.index') }}" class="card-link">Lihat semua</a></x-slot>

                @forelse ($kelompokTerbaru as $kelompok)
                    @php($kegiatanTerbaru = $kelompok->kegiatanKelompoks->first())
                    <div class="list-row">
                        <x-icon-badge :tone="$nadaAvatar[$loop->index % count($nadaAvatar)]">{{ mb_strtoupper(mb_substr($kelompok->nama_kelompok, 0, 1)) }}</x-icon-badge>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $kelompok->nama_kelompok }}</p>
                            <p class="truncate text-xs text-ink-500">
                                {{ $kegiatanTerbaru?->jenis_kegiatan ?? '-' }}
                                @if ($kegiatanTerbaru)
                                    · {{ $kegiatanTerbaru->tanggal_kegiatan->format('d/m/Y') }}
                                @endif
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">
                        <i class="fa-solid fa-folder-open text-2xl text-ink-400" aria-hidden="true"></i>
                        Belum ada kelompok binaan.
                    </div>
                @endforelse
            </x-glass-card>
        </div>
        @endif

        @if ($sidebarPage !== 'groups')
        <!-- Baris 2: kawasan unggulan, kawasan teratas, NTE langsung vs tidak langsung -->
        <div id="kawasan" class="grid scroll-mt-6 gap-4 lg:grid-cols-2 xl:grid-cols-[1.15fr_1fr_1.4fr]">
            <x-glass-card :title="$showMonetaryValues ? 'Kawasan Unggulan' : 'Kawasan dengan Kontribusi Tertinggi'">
                @if ($kawasanTeratas->isEmpty())
                    <div class="empty-state">Belum ada data NTE kawasan.</div>
                @else
                    <div x-data="{ i: 0 }">
                        <div class="grid grid-cols-[1fr_4.75rem] gap-3">
                            <div>
                                @foreach ($kawasanTeratas as $k)
                                    <article x-show="i === {{ $loop->index }}" @unless ($loop->first) x-cloak @endunless class="kawasan-card">
                                        <div class="flex items-start justify-between">
                                            <span class="card-chip"></span>
                                            <span class="text-xl font-extrabold italic tracking-wide">{{ $k->fungsi_kawasan }}</span>
                                        </div>
                                        @if ($showMonetaryValues)
                                            <p class="whitespace-nowrap text-base font-semibold tracking-wide"><x-rupiah :value="$k->nte->total_nte" full /></p>
                                        @else
                                            <p class="whitespace-nowrap text-base font-semibold tracking-wide">{{ number_format($persentaseNteByKawasan->get($k->nama_kawasan)['persentase'] ?? 0, 1, ',', '.') }}%</p>
                                        @endif
                                        <div class="flex items-end justify-between gap-3">
                                            <p class="min-w-0 truncate text-sm font-semibold">{{ $k->nama_kawasan }}</p>
                                            <div class="shrink-0 text-right">
                                                <p class="text-[10px] text-white/70">Desa</p>
                                                <p class="text-xs font-semibold">{{ $k->jumlah_desa_difasilitasi }}/{{ $k->jumlah_desa_sekitar }}</p>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>

                            @if (Auth::check() && Auth::user()->isAdmin())
                                <a href="{{ route('kelompok.create') }}" class="add-tile">
                                    <span class="grid size-9 place-items-center rounded-full border border-slate-300"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
                                    Tambah Kelompok
                                </a>
                            @endif
                        </div>

                        <div class="mt-4 flex justify-center gap-2">
                            @foreach ($kawasanTeratas as $k)
                                <button type="button" class="carousel-dot" :class="{ 'carousel-dot-active': i === {{ $loop->index }} }"
                                        @click="i = {{ $loop->index }}" aria-label="Tampilkan {{ $k->nama_kawasan }}"></button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-glass-card>

            <x-glass-card :title="$showMonetaryValues ? 'Kawasan Teratas' : 'Kontribusi NTE Kawasan'">
                <x-slot name="action"><span class="card-pill">{{ $showMonetaryValues ? 'Total NTE' : 'Bagian dari Total (%)' }}</span></x-slot>

                @forelse ($kawasanTeratas as $k)
                    <div class="list-row">
                        <x-icon-badge :tone="$nadaFungsi[$k->fungsi_kawasan] ?? 'amber'" class="text-[11px]">{{ $k->fungsi_kawasan }}</x-icon-badge>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $k->nama_kawasan }}</p>
                            <p class="text-xs text-ink-500">{{ $k->jumlah_desa_sekitar }} desa sekitar</p>
                        </div>
                        @if ($showMonetaryValues)
                            <p class="shrink-0 text-sm font-semibold"><x-rupiah :value="$k->nte->total_nte" /></p>
                        @else
                            <p class="shrink-0 text-sm font-semibold">{{ number_format($persentaseNteByKawasan->get($k->nama_kawasan)['persentase'] ?? 0, 1, ',', '.') }}%</p>
                        @endif
                    </div>
                @empty
                    <div class="empty-state">Belum ada data NTE kawasan.</div>
                @endforelse
            </x-glass-card>

            <x-glass-card title="Komposisi NTE" class="lg:col-span-2 xl:col-span-1">
                <x-slot name="action"><span class="card-pill">8 kawasan teratas</span></x-slot>

                <div class="flex items-end justify-between gap-3">
                    <div>
                        @if ($showMonetaryValues)
                            <p class="big-number"><x-rupiah :value="$totalLangsung" /></p>
                        @else
                            <p class="big-number">{{ number_format($porsiLangsung, 1, ',', '.') }}%</p>
                        @endif
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-ink-500">
                            <span class="chip chip-up"><i class="fa-solid fa-arrow-up text-[9px]" aria-hidden="true"></i>{{ number_format($porsiLangsung, 1, ',', '.') }}%</span>
                            NTE langsung dari total
                        </p>
                    </div>
                    <ul class="space-y-1.5 text-xs text-ink-700">
                        <li class="flex items-center gap-2"><span class="legend-dot bg-brand-500"></span>Langsung</li>
                        <li class="flex items-center gap-2"><span class="legend-dot bg-[#7fb4f0]"></span>Tidak langsung</li>
                    </ul>
                </div>

                <div class="relative mt-4 h-52">
                    <canvas id="chart-split" role="img" aria-label="Grafik batang NTE langsung dan tidak langsung per kawasan"></canvas>
                </div>
            </x-glass-card>
        </div>
        @endif

        @if ($sidebarPage !== 'areas')
        <!-- Tabel kelompok binaan -->
        <x-glass-card id="kelompok" class="scroll-mt-6 p-0 sm:p-0">
            <header @class([
                'px-5 pb-3 pt-5',
                'flex flex-col gap-4' => $sidebarPage === 'groups',
                'flex flex-wrap items-center justify-between gap-3' => $sidebarPage !== 'groups',
            ])>
                <div>
                    <h2 class="card-title">Daftar Kelompok Binaan</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Kelompok masyarakat di sekitar kawasan konservasi BKSDA Sulteng.</p>
                </div>
                <div @class([
                    'grid w-full grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center' => $sidebarPage === 'groups',
                    'flex flex-wrap items-center gap-2' => $sidebarPage !== 'groups',
                ])>
                    @if ($sidebarPage === 'groups')
                        <label class="search-box col-span-2 w-full min-w-0 sm:col-span-1 sm:min-w-[220px] sm:flex-1" for="groupSearch">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input id="groupSearch" type="search" placeholder="Cari nama, desa, atau usaha…" aria-label="Cari kelompok binaan">
                        </label>
                    @endif
                    @if (Auth::check() && Auth::user()->isAdmin())
                        @if ($sidebarPage === 'groups')
                            <a href="{{ route('kelompok.export', ['format' => 'csv']) }}"
                               data-group-export
                               data-export-base="{{ route('kelompok.export', ['format' => 'csv']) }}"
                               class="btn-ghost min-h-11 justify-center whitespace-nowrap px-3 text-xs"
                               aria-label="Unduh seluruh data atau hasil pencarian dalam format CSV">
                                <i class="fa-solid fa-file-csv text-emerald-700" aria-hidden="true"></i>
                                Unduh CSV
                            </a>
                            <a href="{{ route('kelompok.export', ['format' => 'xlsx']) }}"
                               data-group-export
                               data-export-base="{{ route('kelompok.export', ['format' => 'xlsx']) }}"
                               class="btn-ghost min-h-11 justify-center whitespace-nowrap px-3 text-xs"
                               aria-label="Unduh seluruh data atau hasil pencarian dalam format Excel">
                                <i class="fa-solid fa-file-excel text-emerald-700" aria-hidden="true"></i>
                                Unduh Excel
                            </a>
                        @endif
                        <a href="{{ route('kelompok.create') }}"
                           @class([
                               'btn-brand',
                               'min-h-11 justify-center whitespace-nowrap px-3 col-span-2 sm:col-span-1' => $sidebarPage === 'groups',
                           ])>
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            Tambah Kelompok
                        </a>
                    @endif
                </div>
            </header>

            <div class="overflow-x-auto px-3 pb-3">
                <table class="glass-table min-w-max" id="kelompokTable">
                    <thead>
                        <tr>
                            @foreach ($groupColumns as $label => $attribute)
                                <th @class([
                                    'whitespace-nowrap px-4 py-3 text-left',
                                    'w-14 text-center' => $attribute === 'no',
                                    'text-center' => in_array($attribute, ['tahun_pembinaan', 'tahun_pembentukan', 'tahun_monitoring', 'status_kelompok'], true),
                                ])>{{ $label }}</th>
                            @endforeach
                            @if (Auth::check() && Auth::user()->isAdmin())
                                <th class="w-36 whitespace-nowrap px-4 py-3 text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kelompoks as $index => $kelompok)
                            <tr data-search="{{ mb_strtolower(implode(' ', array_filter([$kelompok->nama_kelompok, $kelompok->desa?->nama_desa, $kelompok->jenis_usaha]))) }}">
                                @foreach ($groupColumns as $label => $attribute)
                                    @php($value = match ($attribute) {
                                        'no' => $index + 1,
                                        'kecamatan' => $kelompok->kecamatan ?? $kelompok->desa?->kecamatan,
                                        'kabupaten' => $kelompok->kabupaten ?? $kelompok->desa?->kabupaten,
                                        default => data_get($kelompok, $attribute),
                                    })
                                    <td @class([
                                        'px-4 py-3 align-middle whitespace-nowrap' => $attribute !== 'catatan_kebutuhan_hasil_monev',
                                        'text-ink-500' => $attribute === 'no',
                                        'text-center' => in_array($attribute, ['no', 'tahun_pembinaan', 'tahun_pembentukan', 'tahun_monitoring', 'status_kelompok'], true),
                                        'whitespace-nowrap font-semibold text-brand-700' => $attribute === 'jumlah_bantuan',
                                        'max-w-[180px] px-4 py-3 align-middle whitespace-pre-line break-words' => $attribute === 'catatan_kebutuhan_hasil_monev',
                                    ])>
                                        @if ($attribute === 'nama_kelompok')
                                            <div class="flex min-w-[220px] items-center gap-3">
                                                <span class="avatar">{{ mb_strtoupper(mb_substr($value ?? 'K', 0, 1)) }}</span>
                                                <div class="whitespace-nowrap">
                                                    <p class="font-semibold">{{ $value ?? '-' }}</p>
                                                </div>
                                            </div>
                                        @elseif ($attribute === 'kawasan.nama_kawasan')
                                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                                                <i class="fa-solid fa-location-dot shrink-0 text-rose-500" aria-hidden="true"></i>
                                                <span>{{ $value ?? '-' }}</span>
                                            </span>
                                        @elseif ($attribute === 'jumlah_bantuan' && $value !== null && $value !== '')
                                            <x-rupiah :value="$value" full />
                                        @else
                                            {{ $value ?? '-' }}
                                        @endif
                                    </td>
                                @endforeach
                                @if (Auth::check() && Auth::user()->isAdmin())
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <a href="{{ route('kelompok.show', $kelompok->id) }}" class="btn-icon shrink-0" title="Lihat detail" aria-label="Lihat detail {{ $kelompok->nama_kelompok }}">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </a>
                                            <a href="{{ route('kelompok.edit', $kelompok->id) }}" class="btn-icon shrink-0" title="Edit data" aria-label="Edit {{ $kelompok->nama_kelompok }}">
                                                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                            </a>
                                            <form action="{{ route('kelompok.destroy', $kelompok->id) }}" method="POST" class="inline shrink-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon-danger" title="Hapus data" aria-label="Hapus {{ $kelompok->nama_kelompok }}"
                                                        onclick="return confirm('Yakin ingin menghapus data kelompok ini?')">
                                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($groupColumns) + (Auth::check() && Auth::user()->isAdmin() ? 1 : 0) }}">
                                    <div class="empty-state">
                                        <i class="fa-solid fa-folder-open text-2xl text-ink-400" aria-hidden="true"></i>
                                        Belum ada data kelompok binaan yang terdaftar.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-glass-card>
        @endif

        @if ($sidebarPage === 'dashboard')
        <x-glass-card id="clustering" class="scroll-mt-6">
            <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="card-title">Data Mining: K-Means Clustering Kawasan</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Fitur: Total NTE, jumlah desa sekitar, dan rasio desa difasilitasi. Data dinormalisasi dengan Min-Max sebelum pengelompokan.</p>
                </div>
                <span class="chip chip-neutral px-3 py-1.5"><i class="fa-solid fa-brain" aria-hidden="true"></i> Data Mining</span>
            </header>

            @if ($clusterAnalysis['status'] === 'ok')
                <div class="relative h-80">
                    <canvas id="chart-cluster" role="img" aria-label="Diagram sebar hasil K-Means berdasarkan total NTE, dengan warna berbeda untuk setiap cluster"></canvas>
                </div>
                <p class="mt-3 text-xs text-ink-500">Kelompok diurutkan menurut rerata NTE. Hasil bersifat eksploratif dan perlu ditafsirkan bersama kondisi lapangan; silhouette adalah validasi internal, bukan bukti sebab-akibat.</p>
            @else
                <div class="empty-state">Clustering belum dapat dijalankan: diperlukan sedikitnya tiga kawasan valid dengan pola fitur yang berbeda.</div>
            @endif

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <p class="text-xs text-ink-500">Data yang dianalisis</p>
                    <p class="mt-1 text-lg font-bold">{{ $clusterAnalysis['sample_count'] }} kawasan</p>
                    @if ($clusterAnalysis['excluded_count'] > 0)
                        <p class="text-xs text-amber-700">{{ $clusterAnalysis['excluded_count'] }} data tidak valid dikeluarkan</p>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <p class="text-xs text-ink-500">Jumlah cluster</p>
                    <p class="mt-1 text-lg font-bold">K = {{ $clusterAnalysis['k'] }}</p>
                    <p class="text-xs text-ink-500">K-Means, maksimal 100 iterasi</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <p class="text-xs text-ink-500">Validasi silhouette</p>
                    <p class="mt-1 text-lg font-bold">{{ $clusterAnalysis['silhouette'] !== null ? number_format($clusterAnalysis['silhouette'], 3, ',', '.') : 'Belum tersedia' }}</p>
                    <p class="text-xs text-ink-500">Rentang -1 sampai 1; makin tinggi umumnya makin terpisah</p>
                </div>
                @foreach ($clusterAnalysis['clusters'] as $cluster)
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                        <p class="text-xs text-ink-500">{{ $cluster['name'] }} ({{ $cluster['count'] }} kawasan)</p>
                        @if ($showMonetaryValues)
                            <p class="mt-1 text-sm font-bold">NTE rata-rata Rp {{ number_format($cluster['mean_nte_million'], 1, ',', '.') }} juta</p>
                        @else
                            <p class="mt-1 text-sm font-bold">Desa sekitar rata-rata {{ number_format($cluster['mean_villages'], 1, ',', '.') }}</p>
                        @endif
                        <p class="text-xs text-ink-500">Fasilitasi desa rata-rata {{ number_format($cluster['mean_coverage_percent'], 1, ',', '.') }}%</p>
                    </div>
                @endforeach
            </div>
        </x-glass-card>
        @endif

    </div>

    <script type="application/json" id="dashboard-data">@json($charts, JSON_HEX_TAG | JSON_HEX_AMP)</script>
</x-app-layout>
