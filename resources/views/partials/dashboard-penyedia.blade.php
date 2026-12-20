@php
    use App\Models\Lamaran;

    $penyediaProfile = Auth::user()->penyediaProfile;

    $totalLowongan = 0;
    $lowonganAktif = 0;
    $totalPelamar = 0;
    $lamaranPerluDitinjau = 0;
    $lowonganTerbaru = collect();
    $aktivitasTerbaru = collect();

    if ($penyediaProfile) {
        $lowonganIds = $penyediaProfile->lowongan()->pluck('id');

        $totalLowongan = $lowonganIds->count();
        $lowonganAktif = $penyediaProfile->lowongan()->aktif()->count();

        if ($lowonganIds->isNotEmpty()) {
            $lamaranBaseQuery = Lamaran::whereIn('lowongan_id', $lowonganIds)
                ->where('status_lamaran', '!=', Lamaran::STATUS_DIBATALKAN);

            $totalPelamar = (clone $lamaranBaseQuery)->count();
            $lamaranPerluDitinjau = (clone $lamaranBaseQuery)
                ->where('status_lamaran', Lamaran::STATUS_TERKIRIM)
                ->count();

            $lowonganTerbaru = $penyediaProfile->lowongan()
                ->withCount([
                    'lamaran as jumlah_pelamar' => function ($query) {
                        $query->where('status_lamaran', '!=', Lamaran::STATUS_DIBATALKAN);
                    },
                ])
                ->latest()
                ->take(5)
                ->get();

            $aktivitasLowongan = $penyediaProfile->lowongan()
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($item) {
                    return [
                        'ikon'      => 'megaphone',
                        'warna'     => 'bg-cyan-50 text-cyan-700 border-cyan-100',
                        'judul'     => 'Lowongan dipublikasikan',
                        'deskripsi' => 'Posisi "' . $item->judul_posisi . '" berhasil dibuat.',
                        'waktu'     => $item->created_at,
                        'url'       => route('penyedia.lowongan.show', $item->id),
                    ];
                });

            $aktivitasLamaran = Lamaran::with(['mahasiswa', 'lowongan'])
                ->whereIn('lowongan_id', $lowonganIds)
                ->where('status_lamaran', '!=', Lamaran::STATUS_DIBATALKAN)
                ->latest('updated_at')
                ->take(8)
                ->get()
                ->map(function ($lamaran) {
                    $namaPelamar = $lamaran->mahasiswa->nama_lengkap ?? 'Mahasiswa';
                    $judulPosisi = $lamaran->lowongan->judul_posisi ?? 'Lowongan';
                    $urlPelamar  = $lamaran->lowongan_id
                        ? route('penyedia.lowongan.pelamar', $lamaran->lowongan_id)
                        : route('penyedia.lowongan.index');

                    if ($lamaran->status_lamaran === Lamaran::STATUS_TERKIRIM) {
                        return [
                            'ikon'      => 'user-plus',
                            'warna'     => 'bg-blue-50 text-blue-700 border-blue-100',
                            'judul'     => 'Pelamar baru masuk',
                            'deskripsi' => $namaPelamar . ' melamar pada posisi "' . $judulPosisi . '".',
                            'waktu'     => $lamaran->created_at,
                            'url'       => $urlPelamar,
                        ];
                    }

                    $warnaStatus = match ($lamaran->status_lamaran) {
                        Lamaran::STATUS_DITERIMA => 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        Lamaran::STATUS_DITOLAK  => 'bg-rose-50 text-rose-700 border-rose-100',
                        default                  => 'bg-indigo-50 text-indigo-700 border-indigo-100',
                    };

                    return [
                        'ikon'      => 'refresh-cw',
                        'warna'     => $warnaStatus,
                        'judul'     => 'Status lamaran: ' . $lamaran->status_lamaran,
                        'deskripsi' => 'Lamaran ' . $namaPelamar . ' untuk "' . $judulPosisi . '" diperbarui.',
                        'waktu'     => $lamaran->updated_at ?? $lamaran->created_at,
                        'url'       => $urlPelamar,
                    ];
                });

            $aktivitasTerbaru = $aktivitasLowongan
                ->concat($aktivitasLamaran)
                ->sortByDesc(fn ($item) => $item['waktu'] ? $item['waktu']->getTimestamp() : 0)
                ->take(6)
                ->values();
        }
    }
@endphp

<!-- 1. Statistik Dashboard Penyedia -->
<section class="mb-8" aria-label="Ringkasan Statistik Penyedia">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight">
                Ringkasan Rekrutmen
            </h2>
            <p class="text-xs text-slate-500">
                Pantau performa lowongan dan progres seleksi pelamar organisasi Anda secara real-time.
            </p>
        </div>
        <span class="inline-flex items-center gap-1.5 self-start sm:self-auto px-3 py-1 rounded-full bg-white border border-slate-200 text-[11px] font-semibold text-slate-600 shadow-sm">
            <span class="w-2 h-2 rounded-full bg-cyan-500"></span>
            Data Aktual
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Card 1: Total Lowongan -->
        <div class="group bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm hover:shadow-md hover:border-blue-200 hover:-translate-y-0.5 transition-all duration-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Total Lowongan</p>
                    <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">{{ $totalLowongan }}</p>
                    <p class="text-[11px] text-slate-400 mt-1">Seluruh posisi yang dibuat</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 ring-1 ring-blue-100 group-hover:bg-blue-600 group-hover:text-white transition-colors duration-200">
                    <i data-lucide="briefcase" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Card 2: Lowongan Aktif -->
        <div class="group bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm hover:shadow-md hover:border-cyan-200 hover:-translate-y-0.5 transition-all duration-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Lowongan Aktif</p>
                    <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">{{ $lowonganAktif }}</p>
                    <p class="text-[11px] text-cyan-600 font-medium mt-1">Sedang dibuka untuk pelamar</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0 ring-1 ring-cyan-100 group-hover:bg-cyan-600 group-hover:text-white transition-colors duration-200">
                    <i data-lucide="badge-check" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Pelamar -->
        <div class="group bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm hover:shadow-md hover:border-indigo-200 hover:-translate-y-0.5 transition-all duration-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Total Pelamar</p>
                    <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">{{ $totalPelamar }}</p>
                    <p class="text-[11px] text-slate-400 mt-1">Kandidat mahasiswa terdaftar</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 ring-1 ring-indigo-100 group-hover:bg-indigo-600 group-hover:text-white transition-colors duration-200">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- Card 4: Lamaran Perlu Ditinjau -->
        <div class="group bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm hover:shadow-md hover:border-amber-200 hover:-translate-y-0.5 transition-all duration-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-500">Lamaran Perlu Ditinjau</p>
                    <p class="text-3xl font-extrabold text-slate-900 tracking-tight mt-2">{{ $lamaranPerluDitinjau }}</p>
                    <p class="text-[11px] {{ $lamaranPerluDitinjau > 0 ? 'text-amber-600 font-medium' : 'text-slate-400' }} mt-1">
                        {{ $lamaranPerluDitinjau > 0 ? 'Menunggu peninjauan Anda' : 'Semua lamaran sudah ditinjau' }}
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 ring-1 ring-amber-100 group-hover:bg-amber-500 group-hover:text-white transition-colors duration-200">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Tiga Menu Utama Penyedia (Dipercantik) -->
<section class="mb-8" aria-label="Menu Utama Penyedia">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 sm:gap-6">

        <!-- Kartu 1 Penyedia: Kelola Lowongan -->
        <div class="group relative overflow-hidden bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-lg hover:border-blue-200 hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-blue-600 to-cyan-500 opacity-85"></div>
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center ring-1 ring-blue-100 group-hover:scale-105 transition-transform duration-200">
                        <i data-lucide="folder-kanban" class="w-5 h-5"></i>
                    </div>
                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700">
                        {{ $lowonganAktif }} Aktif
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Kelola Lowongan</h3>
                <p class="text-xs leading-relaxed text-slate-500 mb-5">
                    Buat lowongan magang atau kerja baru, perbarui detail posisi, dan atur status publikasi lowongan Anda.
                </p>
            </div>

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('penyedia.lowongan.index') }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white text-xs font-bold transition-colors duration-200">
                    Daftar Lowongan &rarr;
                </a>
                <a href="{{ route('penyedia.lowongan.create') }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white text-xs font-bold transition-colors duration-200">
                    + Tambah Lowongan
                </a>
            </div>
        </div>

        <!-- Kartu 2 Penyedia: Kelola Pelamar -->
        <div class="group relative overflow-hidden bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-lg hover:border-cyan-200 hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-cyan-500 to-blue-600 opacity-85"></div>
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-700 flex items-center justify-center ring-1 ring-cyan-100 group-hover:scale-105 transition-transform duration-200">
                        <i data-lucide="user-check" class="w-5 h-5"></i>
                    </div>
                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full {{ $lamaranPerluDitinjau > 0 ? 'bg-amber-50 text-amber-700' : 'bg-cyan-50 text-cyan-700' }}">
                        {{ $lamaranPerluDitinjau > 0 ? $lamaranPerluDitinjau . ' Perlu Ditinjau' : $totalPelamar . ' Pelamar' }}
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Kelola Pelamar</h3>
                <p class="text-xs leading-relaxed text-slate-500 mb-5">
                    Tinjau daftar kandidat mahasiswa yang melamar, unduh CV, dan kelola seleksi pada setiap lowongan.
                </p>
            </div>

            <div class="pt-4 border-t border-slate-100">
                <a href="{{ route('penyedia.lowongan.index') }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-xl bg-cyan-50 hover:bg-cyan-600 text-cyan-700 hover:text-white text-xs font-bold transition-colors duration-200">
                    Lihat Pelamar per Lowongan &rarr;
                </a>
            </div>
        </div>

        <!-- Kartu 3 Penyedia: Profil Akun -->
        <div class="group relative overflow-hidden bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-lg hover:border-indigo-200 hover:-translate-y-1 transition-all duration-200 flex flex-col justify-between">
            <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-indigo-600 to-blue-700 opacity-85"></div>
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center ring-1 ring-indigo-100 group-hover:scale-105 transition-transform duration-200">
                        <i data-lucide="building-2" class="w-5 h-5"></i>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                        Akun Terverifikasi
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1.5">Profil Akun</h3>
                <p class="text-xs text-slate-500 truncate mb-1">
                    Email: {{ Auth::user()->email }}
                </p>
                @if($penyediaProfile && ($penyediaProfile->bidang_usaha || $penyediaProfile->kota))
                    <p class="text-[11px] text-slate-400 truncate mb-4">
                        {{ collect([$penyediaProfile->bidang_usaha, $penyediaProfile->kota])->filter()->implode(' • ') }}
                    </p>
                @else
                    <p class="text-[11px] text-slate-400 mb-4">
                        Lengkapi identitas & logo organisasi Anda agar lebih dipercaya kandidat.
                    </p>
                @endif
            </div>

            <div class="pt-4 border-t border-slate-100">
                <a href="{{ route('penyedia.profil') }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white text-xs font-bold transition-colors duration-200">
                    Kelola Profil Organisasi &rarr;
                </a>
            </div>
        </div>

    </div>
</section>

<!-- 3. Lowongan Terbaru & Aktivitas Terbaru -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Panel Kiri: Lowongan Terbaru (Maksimal 5) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Lowongan Terbaru</h2>
                    <p class="text-xs text-slate-500">Menampilkan hingga 5 lowongan terakhir organisasi Anda.</p>
                </div>
            </div>
            <a href="{{ route('penyedia.lowongan.index') }}"
               class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:text-blue-700 transition">
                Lihat Semua Lowongan
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        @if($lowonganTerbaru->isEmpty())
            <div class="px-6 py-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="briefcase" class="w-6 h-6"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-800 mb-1">Belum Ada Lowongan Dipublikasikan</h3>
                <p class="text-xs text-slate-500 max-w-sm mx-auto mb-5">
                    Mulai publikasikan lowongan pertama Anda agar mahasiswa dari berbagai perguruan tinggi dapat melamar.
                </p>
                <a href="{{ route('penyedia.lowongan.create') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    Buat Lowongan Pertama
                </a>
            </div>
        @else
            <!-- Tampilan Tabel Desktop / Tablet -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-6 py-3.5">Posisi</th>
                            <th class="px-4 py-3.5">Tanggal Dibuat</th>
                            <th class="px-4 py-3.5 text-center">Pelamar</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($lowonganTerbaru as $item)
                            @php
                                $sedangAktif = $item->isAktif();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-slate-800 line-clamp-1">{{ $item->judul_posisi }}</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">
                                        {{ collect([$item->jenis_pekerjaan, $item->lokasi_kota ?: $item->tipe_lokasi])->filter()->implode(' • ') }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-slate-600 whitespace-nowrap">
                                    {{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}
                                </td>
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    <a href="{{ route('penyedia.lowongan.pelamar', $item->id) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 font-bold transition">
                                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                        {{ $item->jumlah_pelamar }}
                                    </a>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    @if($sedangAktif)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            Ditutup
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <a href="{{ route('penyedia.lowongan.show', $item->id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white font-bold transition">
                                        Detail
                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Card Responsif Smartphone -->
            <div class="md:hidden divide-y divide-slate-100">
                @foreach($lowonganTerbaru as $item)
                    @php
                        $sedangAktif = $item->isAktif();
                    @endphp
                    <div class="p-4 space-y-3 hover:bg-slate-50/70 transition-colors">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-800 truncate">{{ $item->judul_posisi }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    Dibuat {{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}
                                </p>
                            </div>
                            @if($sedangAktif)
                                <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                    Aktif
                                </span>
                            @else
                                <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 text-[11px] font-bold">
                                    Ditutup
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <a href="{{ route('penyedia.lowongan.pelamar', $item->id) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-blue-600">
                                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                {{ $item->jumlah_pelamar }} Pelamar
                            </a>
                            <a href="{{ route('penyedia.lowongan.show', $item->id) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-700 hover:text-white text-xs font-bold transition">
                                Lihat Detail
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Panel Kanan: Aktivitas Terbaru -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-cyan-50 text-cyan-700 flex items-center justify-center shrink-0">
                    <i data-lucide="activity" class="w-4 h-4"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Aktivitas Terbaru</h2>
                    <p class="text-xs text-slate-500">Pembaruan lowongan & lamaran masuk.</p>
                </div>
            </div>
        </div>

        <div class="p-6">
            @if($aktivitasTerbaru->isEmpty())
                <div class="py-8 px-4 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center">
                    <div class="w-11 h-11 rounded-2xl bg-white border border-slate-200 text-slate-400 flex items-center justify-center mx-auto mb-3 shadow-sm">
                        <i data-lucide="inbox" class="w-5 h-5"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800 mb-1">Belum Ada Aktivitas Terbaru</h3>
                    <p class="text-xs text-slate-500 leading-relaxed max-w-xs mx-auto">
                        Aktivitas seperti publikasi lowongan baru, mahasiswa yang melamar, dan pembaruan status seleksi akan tampil di sini secara otomatis.
                    </p>
                </div>
            @else
                <ol class="space-y-4">
                    @foreach($aktivitasTerbaru as $aktivitas)
                        <li class="group flex items-start gap-3.5 p-3 -mx-3 rounded-xl hover:bg-slate-50 transition-colors">
                            <div class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0 mt-0.5 {{ $aktivitas['warna'] }}">
                                <i data-lucide="{{ $aktivitas['ikon'] }}" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <a href="{{ $aktivitas['url'] }}"
                                       class="text-xs font-bold text-slate-800 group-hover:text-blue-600 transition-colors line-clamp-1">
                                        {{ $aktivitas['judul'] }}
                                    </a>
                                    <span class="text-[10px] font-medium text-slate-400 whitespace-nowrap shrink-0">
                                        {{ $aktivitas['waktu'] ? $aktivitas['waktu']->diffForHumans() : '-' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                    {{ $aktivitas['deskripsi'] }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>

</section>
