<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KerjaKita - Beranda & Dashboard Statistik</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @if(Auth::user()->role !== 'mahasiswa')
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
        <script src="https://unpkg.com/lucide@latest"></script>
        <style>
            body {
                font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
            }
        </style>
    @endif
</head>
<body class="bg-slate-50 min-h-screen flex flex-col text-slate-800">

    <!-- Navbar -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between gap-4">

            <!-- Logo sebelah kiri -->
            <a href="{{ route('dashboard') }}" class="flex items-center shrink-0">
                <img
                    src="{{ asset('images/kerjakita-logo.png') }}"
                    alt="Logo KerjaKita"
                    class="h-14 w-auto object-contain"
                >
            </a>

            <!-- Navigasi mahasiswa tetap dipertahankan -->
            @if(Auth::user()->role === 'mahasiswa')
                <div class="hidden md:flex items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="px-3 py-1.5 text-xs font-bold text-blue-600 border-b-2 border-blue-600 transition">
                        Dashboard
                    </a>
                    <a href="{{ route('mahasiswa.lowongan') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">
                        Cari Lowongan
                    </a>
                    <a href="{{ route('mahasiswa.lowongan_tersimpan') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">
                        Lowongan Tersimpan
                    </a>
                    <a href="{{ route('mahasiswa.lamaran') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">
                        Riwayat Lamaran
                    </a>
                    <a href="{{ route('mahasiswa.profil') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">
                        Profil Mahasiswa
                    </a>
                </div>
            @endif

            <!-- Identitas akun dan Logout di sebelah kanan -->
            <div class="flex items-center gap-4 ml-auto">
                <div class="text-right">
                    <p class="text-sm font-bold text-slate-800">
                        {{ Auth::user()->role === 'penyedia' ? (Auth::user()->penyediaProfile?->nama_organisasi ?: Auth::user()->name) : Auth::user()->name }}
                    </p>
                    <p class="text-[11px] font-semibold text-blue-600 uppercase">
                        {{ Auth::user()->role }}
                    </p>
                </div>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition">
                        Logout
                    </button>
                </form>
            </div>

        </div>
    </nav>

    <!-- Konten Utama -->
    <main class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex-1">

        @if (session('success'))
            <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-sm text-green-700 font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700 font-medium">
                {{ session('error') }}
            </div>
        @endif

        <!-- Hero Banner -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 rounded-3xl p-8 text-white shadow-lg mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div>
                @php
                    $jam = now()->hour;
                    $sapaan = match (true) {
                        $jam < 11 => ['Selamat pagi', '☀️'],
                        $jam < 15 => ['Selamat siang', '🌤️'],
                        $jam < 18 => ['Selamat sore', '🌇'],
                        default   => ['Selamat malam', '🌙'],
                    };
                @endphp
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold tracking-wide uppercase">
                        Portal Karir Kampus • KerjaKita
                    </span>
                    <span dusk="sapaan-waktu" class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white/10 text-[11px] font-semibold text-blue-50">
                        {{ $sapaan[1] }} {{ $sapaan[0] }} &middot; {{ now()->locale('id')->translatedFormat('l, j F Y') }}
                    </span>
                </div>

                <h1 class="text-2xl font-bold mb-2">
                    Selamat Datang di KerjaKita, {{ Auth::user()->role === 'penyedia' ? (Auth::user()->penyediaProfile?->nama_organisasi ?: Auth::user()->name) : Auth::user()->name }}!
                </h1>

                <p class="text-sm text-blue-100 max-w-2xl">
                    @if(Auth::user()->role === 'mahasiswa')
                        Pantau kelengkapan profil akademik, progres pengajuan lamaran, dan temukan peluang magang atau kerja yang sesuai dengan keahlian Anda.
                    @else
                        Kelola lowongan pekerjaan dan temukan talenta mahasiswa terbaik dari berbagai perguruan tinggi.
                    @endif
                </p>
            </div>

            @if(Auth::user()->role === 'mahasiswa')
                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="{{ route('mahasiswa.lowongan') }}" class="px-4 py-2.5 bg-white text-blue-700 hover:bg-blue-50 text-xs font-bold rounded-xl shadow-sm transition">
                        Cari Lowongan
                    </a>
                    <a href="{{ route('mahasiswa.profil') }}" class="px-4 py-2.5 bg-blue-500/40 hover:bg-blue-500/60 border border-white/25 text-white text-xs font-bold rounded-xl transition">
                        Lengkapi Profil
                    </a>
                </div>
            @endif
        </div>

        @if(Auth::user()->role === 'mahasiswa' && !empty($dashboardData))

        <!-- PBI-20: Panel Dashboard Statistik Mahasiswa -->
        <section class="mb-8" dusk="panel-statistik">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">
                        Ringkasan Statistik & Overview Mahasiswa
                    </h2>
                    <p class="text-xs text-slate-500">
                        Data kelengkapan profil dan status lamaran kerja Anda secara real-time.
                    </p>
                </div>

                <span class="text-[11px] font-semibold px-3 py-1 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200">
                    Data Terkini
                </span>
            </div>

            @php
                $persen = $dashboardData['persentase'];
                $badgeColor = $persen === 100
                    ? 'bg-emerald-50 text-emerald-600'
                    : ($persen >= 70 ? 'bg-blue-50 text-blue-600' : 'bg-amber-50 text-amber-600');
                $barColor = $persen === 100 ? 'bg-emerald-500' : 'bg-blue-600';
            @endphp

            <!-- 4 Kartu Metrik Utama -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">

                <!-- Metrik 1 -->
                <div dusk="stat-kelengkapan" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Kelengkapan Profil
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md {{ $badgeColor }}">
                            {{ $dashboardData['status_label'] }}
                        </span>
                    </div>

                    <div class="flex items-baseline gap-2 mb-3">
                        <span class="text-3xl font-extrabold text-slate-800">{{ $persen }}%</span>
                        <span class="text-xs text-slate-400">
                            ({{ $dashboardData['terisi'] }}/{{ $dashboardData['total'] }} item)
                        </span>
                    </div>

                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full {{ $barColor }} rounded-full transition-all duration-500" style="width: {{ $persen }}%"></div>
                    </div>

                    @php $itemBerikutnya = collect($dashboardData['checklist'])->firstWhere('filled', false); @endphp
                    @if($itemBerikutnya)
                        <a dusk="langkah-berikutnya" href="{{ route('mahasiswa.profil') }}" class="mt-3 flex items-center justify-between gap-2 text-[11px] font-semibold text-blue-600 hover:text-blue-700">
                            <span class="truncate">Berikutnya: lengkapi {{ $itemBerikutnya['label'] }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        <p class="mt-3 text-[11px] font-semibold text-emerald-600">🎉 Profil siap dilirik mitra!</p>
                    @endif
                </div>

                <!-- Metrik 2 -->
                <div dusk="stat-total-lamaran" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Total Lamaran
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-600">
                            Semua
                        </span>
                    </div>

                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-slate-800">
                            {{ $dashboardData['total_lamaran'] }}
                        </span>
                        <span class="text-xs text-slate-500">berkas terkirim</span>
                    </div>

                    <p class="text-[11px] text-slate-400 mt-3">
                        Seluruh pengajuan aktif di sistem
                    </p>
                </div>

                <!-- Metrik 3 -->
                <div dusk="stat-diterima" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Sudah Diterima
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-600">
                            Lolos
                        </span>
                    </div>

                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-emerald-600">
                            {{ $dashboardData['sudah_diterima'] }}
                        </span>
                        <span class="text-xs text-slate-500">lamaran diterima</span>
                    </div>

                    <p class="text-[11px] text-slate-400 mt-3">
                        Dinyatakan lolos seleksi mitra
                    </p>
                </div>

                <!-- Metrik 4 -->
                <div dusk="stat-belum-diterima" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Belum Diterima
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-amber-50 text-amber-600">
                            Proses / Lainnya
                        </span>
                    </div>

                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-amber-600">
                            {{ $dashboardData['belum_diterima'] }}
                        </span>
                        <span class="text-xs text-slate-500">menunggu / belum lolos</span>
                    </div>

                    <p class="text-[11px] text-slate-400 mt-3">
                        Berstatus Terkirim / Ditinjau / Ditolak
                    </p>
                </div>
            </div>

            <!-- Panel Detail Profil dan Lamaran -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                <!-- Kelengkapan Profil -->
                <div dusk="checklist-profil" class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm">
                                Status Kelengkapan Profil & Berkas
                            </h3>
                            <p class="text-xs text-slate-500">
                                Lengkapi seluruh data diri, CV, transkrip nilai, dan tautan portofolio.
                            </p>
                        </div>

                        <a href="{{ route('mahasiswa.profil') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700">
                            Ubah Profil &rarr;
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($dashboardData['checklist'] as $item)
                            @if($item['filled'])
                                <div class="flex items-center justify-between px-3 py-2 rounded-xl border bg-emerald-50/50 border-emerald-100">
                                    <span class="text-xs font-medium text-slate-700">{{ $item['label'] }}</span>
                                    <span class="text-[11px] font-bold text-emerald-600">✓ Lengkap</span>
                                </div>
                            @else
                                <a href="{{ route('mahasiswa.profil') }}" title="Lengkapi {{ $item['label'] }} di halaman profil"
                                   class="group flex items-center justify-between px-3 py-2 rounded-xl border bg-slate-50 border-slate-200/80 hover:border-amber-300 hover:bg-amber-50/60 transition">
                                    <span class="text-xs font-medium text-slate-500 group-hover:text-slate-700">{{ $item['label'] }}</span>
                                    <span class="text-[11px] font-bold text-amber-600">Belum diisi <span class="opacity-0 group-hover:opacity-100 transition">&rarr;</span></span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>

                <!-- Lamaran Terbaru -->
                <div dusk="lamaran-terbaru" class="lg:col-span-5 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="font-bold text-slate-800 text-sm">Lamaran Terbaru</h3>
                                <p class="text-xs text-slate-500">3 pengajuan lamaran terakhir Anda.</p>
                            </div>

                            <a href="{{ route('mahasiswa.lamaran') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700">
                                Semua &rarr;
                            </a>
                        </div>

                        <div class="space-y-3">
                            @forelse($dashboardData['lamaran_terbaru'] as $lamaran)
                                @php
                                    $statusBadge = match ($lamaran->status_lamaran) {
                                        \App\Models\Lamaran::STATUS_DITERIMA   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        \App\Models\Lamaran::STATUS_DITINJAU   => 'bg-amber-50 text-amber-700 border-amber-200',
                                        \App\Models\Lamaran::STATUS_DITOLAK    => 'bg-red-50 text-red-700 border-red-200',
                                        \App\Models\Lamaran::STATUS_DIBATALKAN => 'bg-slate-100 text-slate-500 border-slate-200',
                                        default                               => 'bg-blue-50 text-blue-700 border-blue-200',
                                    };
                                @endphp

                                <div class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 truncate">
                                            {{ $lamaran->lowongan->judul_posisi ?? '-' }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 truncate">
                                            {{ $lamaran->created_at ? $lamaran->created_at->copy()->locale('id')->translatedFormat('j M Y') : '-' }}
                                        </p>
                                    </div>

                                    <span dusk="status-lamaran-{{ $lamaran->id }}" class="shrink-0 text-[10px] font-bold px-2.5 py-1 rounded-lg border {{ $statusBadge }}">
                                        {{ $lamaran->status_lamaran }}
                                    </span>
                                </div>
                            @empty
                                <div class="p-5 rounded-xl bg-gradient-to-br from-blue-50/80 to-indigo-50/60 border border-dashed border-blue-200 text-center">
                                    <div class="w-11 h-11 mx-auto mb-2 rounded-full bg-white shadow-sm flex items-center justify-center">
                                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.09-.78 2.03-1.86 2.18-2.08.28-4.21.42-6.39.42s-4.31-.14-6.39-.42a2.2 2.2 0 01-1.86-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.66V8.71c0-1.07-.77-2-1.83-2.16a48.4 48.4 0 00-3.42-.39m4.5 8a2.18 2.18 0 01-.75.12H4.5c-.27 0-.52-.04-.75-.12m0 0A2.18 2.18 0 013 12.49V8.71c0-1.07.77-2 1.83-2.16a48.4 48.4 0 013.42-.39m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.91m7.5 0a48.7 48.7 0 00-7.5 0"/>
                                        </svg>
                                    </div>
                                    <p class="text-xs text-slate-500 mb-3">
                                        Anda belum mengajukan lamaran pekerjaan.
                                    </p>
                                    <a href="{{ route('mahasiswa.lowongan') }}" class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                                        Mulai Cari Lowongan &rarr;
                                    </a>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Arsip Lowongan Tersimpan:</span>
                        <a dusk="link-lowongan-tersimpan" href="{{ route('mahasiswa.lowongan_tersimpan') }}" class="font-bold text-indigo-600 hover:text-indigo-700">
                            {{ $dashboardData['lowongan_simpan'] }} Lowongan &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Lowongan Aktif Terbaru (Auto-Update via Polling) -->
        <section class="mb-8" dusk="panel-lowongan-terbaru" id="panelLowonganTerbaru">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">
                        Lowongan Terbaru
                    </h2>
                    <p class="text-xs text-slate-500">
                        Peluang kerja dan magang aktif terbaru dari mitra — diperbarui otomatis.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span id="latestJobsSyncBadge" class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-3 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                        <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                        <span id="latestJobsSyncText">Auto-Update Aktif</span>
                    </span>

                    <a href="{{ route('mahasiswa.lowongan') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 whitespace-nowrap">
                        Semua Lowongan &rarr;
                    </a>
                </div>
            </div>

            <div id="latestJobsGrid" dusk="list-lowongan-terbaru" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($dashboardData['lowongan_terbaru'] as $job)
                    @php $belumDibuka = $job->isBelumDibuka(); @endphp
                    <div class="bg-white p-5 rounded-2xl border {{ $belumDibuka ? 'border-amber-200/80' : 'border-slate-200' }} shadow-sm hover:border-blue-300 transition flex flex-col justify-between gap-4" data-lowongan-id="{{ $job->id }}">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-bold bg-blue-50 text-blue-700">
                                        {{ ucfirst(str_replace('_', ' ', $job->jenis_pekerjaan)) }}
                                    </span>
                                    @if($belumDibuka)
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Belum Dibuka
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Pendaftaran Aktif
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[10px] font-semibold text-slate-500 uppercase">
                                    {{ $job->tipe_lokasi }}
                                </span>
                            </div>

                            <h3 class="text-sm font-bold text-slate-800 leading-snug">
                                {{ $job->judul_posisi }}
                            </h3>

                            <p class="text-xs font-semibold text-slate-600 mt-1">
                                {{ $job->namaPerusahaanTampil() }}
                            </p>

                            <p class="text-[11px] text-slate-500 mt-1">
                                Lokasi: {{ $job->lokasi_kota ?: 'Indonesia' }}
                            </p>

                            @if($belumDibuka && $job->tanggal_mulai_pendaftaran)
                                <p class="text-[11px] text-amber-700 font-semibold mt-1.5">
                                    Dibuka: {{ $job->formatTanggal('tanggal_mulai_pendaftaran', 'j M Y') }}
                                </p>
                            @endif

                            @if($job->tanggal_deadline)
                                <p class="text-[11px] text-slate-500 font-medium mt-1">
                                    Deadline: {{ $job->formatTanggal('tanggal_deadline', 'j M Y') }}
                                </p>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold text-blue-600 truncate">
                                {{ $job->kompensasi ?: 'Sesuai Kesepakatan' }}
                            </span>
                            <a href="{{ route('mahasiswa.lowongan', ['lowongan_id' => $job->id]) }}"
                               class="shrink-0 px-3 py-1.5 {{ $belumDibuka ? 'bg-amber-500 hover:bg-amber-600' : 'bg-blue-600 hover:bg-blue-700' }} text-white text-[11px] font-bold rounded-xl transition">
                                {{ $belumDibuka ? 'Lihat Detail →' : 'Lihat Detail / Lamar →' }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white p-6 rounded-2xl border border-dashed border-slate-200 text-center">
                        <p class="text-xs text-slate-500">
                            Belum ada lowongan aktif terbaru saat ini.
                        </p>
                    </div>
                @endforelse
            </div>
        </section>
        @endif

        @if(Auth::user()->role === 'penyedia' && !empty($penyediaDashboardData))
        <!-- Panel Ringkasan Jumlah Pelamar Masuk Penyedia (Auto-Update via Polling) -->
        <section class="mb-8" dusk="panel-statistik-penyedia" id="panelStatistikPenyedia">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">
                        Ringkasan Lowongan & Pelamar Masuk
                    </h2>
                    <p class="text-xs text-slate-500">
                        Pantau jumlah pelamar yang masuk pada setiap lowongan Anda secara otomatis.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
                        <span id="penyediaSyncText">Auto-Update Aktif</span>
                    </span>

                    <a href="{{ route('penyedia.lowongan.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm shadow-blue-500/25 ring-2 ring-blue-500/20 transition whitespace-nowrap">
                        Kelola Lowongan &rarr;
                    </a>
                </div>
            </div>

            <!-- 4 Kartu Metrik Penyedia -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
                <div dusk="stat-penyedia-total-pelamar" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Total Pelamar Masuk
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-600">
                            Aktif
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span id="statPenyediaTotalPelamar" class="text-3xl font-extrabold text-indigo-600">
                            {{ $penyediaDashboardData['total_pelamar'] }}
                        </span>
                        <span class="text-xs text-slate-500">pelamar</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3">
                        Total lamaran masuk (tidak termasuk dibatalkan)
                    </p>
                </div>

                <div dusk="stat-penyedia-terkirim" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Menunggu Tinjauan
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-600">
                            Terkirim
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span id="statPenyediaTerkirim" class="text-3xl font-extrabold text-slate-800">
                            {{ $penyediaDashboardData['pelamar_terkirim'] }}
                        </span>
                        <span class="text-xs text-slate-500">berkas baru</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3">
                        Pelamar baru yang perlu ditinjau
                    </p>
                </div>

                <div dusk="stat-penyedia-ditinjau" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Proses / Diterima
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-600">
                            Seleksi
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span id="statPenyediaDitinjau" class="text-3xl font-extrabold text-emerald-600">
                            {{ $penyediaDashboardData['pelamar_ditinjau'] + $penyediaDashboardData['pelamar_diterima'] }}
                        </span>
                        <span class="text-xs text-slate-500">kandidat</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3">
                        Ditinjau ({{ $penyediaDashboardData['pelamar_ditinjau'] }}) &bull; Diterima ({{ $penyediaDashboardData['pelamar_diterima'] }})
                    </p>
                </div>

                <div dusk="stat-penyedia-lowongan-aktif" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Lowongan Aktif
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">
                            Publikasi
                        </span>
                    </div>
                    <div class="flex items-baseline gap-2">
                        <span id="statPenyediaLowonganAktif" class="text-3xl font-extrabold text-slate-800">
                            {{ $penyediaDashboardData['lowongan_aktif'] }}
                        </span>
                        <span id="statPenyediaTotalLowongan" class="text-xs text-slate-500">
                            dari {{ $penyediaDashboardData['total_lowongan'] }} lowongan
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-3">
                        <span id="statPenyediaLowonganDitutup">{{ $penyediaDashboardData['lowongan_ditutup'] }}</span> lowongan berstatus ditutup
                    </p>
                </div>
            </div>

            <!-- Pemantauan Pelamar per Lowongan -->
            <div dusk="tabel-pelamar-per-lowongan" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Jumlah Pelamar per Lowongan</h3>
                        <p class="text-xs text-slate-500">Klik tombol Lihat Pelamar untuk meninjau profil dan CV kandidat.</p>
                    </div>
                    <a href="{{ route('penyedia.lowongan.create') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 whitespace-nowrap">
                        + Tambah Lowongan
                    </a>
                </div>

                <div id="penyediaPelamarList" class="divide-y divide-slate-100">
                    @forelse($penyediaDashboardData['pelamar_per_lowongan'] as $item)
                        <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-slate-50/70 transition" data-penyedia-lowongan-id="{{ $item['id'] }}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-slate-800">{{ $item['judul_posisi'] }}</p>
                                    @if($item['status_aktif'])
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            Ditutup
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $item['nama_perusahaan'] }}</p>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold {{ $item['jumlah_pelamar'] > 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                    {{ $item['jumlah_pelamar'] }} Pelamar
                                </span>
                                <a href="{{ $item['pelamar_url'] }}"
                                   class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                                    Lihat Pelamar &rarr;
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-center">
                            <p class="text-xs text-slate-500 mb-2">Belum ada lowongan yang dipublikasikan.</p>
                            <a href="{{ route('penyedia.lowongan.create') }}" class="text-xs font-bold text-blue-600 hover:underline">
                                + Buat Lowongan Pertama
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
        @endif

        @if(Auth::user()->role === 'mahasiswa')

            <!-- Ringkasan Menu Utama -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <!-- Kartu 1 Mahasiswa -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800 mb-1">Eksplorasi Lowongan</h3>
                        <p class="text-xs text-slate-500 mb-4">
                            Lihat daftar posisi magang dan lowongan kerja aktif khusus mahasiswa dengan pencarian dan filter cerdas.
                        </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <a href="{{ route('mahasiswa.lowongan') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-700 transition">
                            Cari Lowongan Sekarang &rarr;
                        </a>
                    </div>
                </div>

                <!-- Kartu 2 Mahasiswa -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800 mb-1">Lowongan Tersimpan & Lamaran</h3>
                        <p class="text-xs text-slate-500 mb-4">
                            Kelola arsip lowongan favorit serta pantau progres lamaran magang dan kerja yang telah diajukan.
                        </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <a href="{{ route('mahasiswa.lowongan_tersimpan') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-700 transition">
                            Tersimpan &rarr;
                        </a>
                        <a href="{{ route('mahasiswa.lamaran') }}" class="inline-flex items-center text-xs font-bold text-indigo-600 hover:text-indigo-700 transition">
                            Riwayat Lamaran &rarr;
                        </a>
                    </div>
                </div>

                <!-- Kartu 3 Mahasiswa -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800 mb-1">Profil Akun</h3>
                        <p class="text-xs text-slate-500 mb-2">
                            Email: {{ Auth::user()->email }}
                        </p>
                        <span class="inline-block text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700">
                            Akun Terverifikasi
                        </span>
                    </div>

                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <a href="{{ route('mahasiswa.profil') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-700 transition">
                            Kelola Profil & CV &rarr;
                        </a>
                    </div>
                </div>

            </div>

        @else

            @include('partials.dashboard-penyedia')

        @endif
    </main>

    @if(Auth::user()->role === 'mahasiswa')
    <script>
        (function () {
            const LATEST_JOBS_URL = @json(route('mahasiswa.lowongan.terbaru', ['limit' => 5]));
            const DETAIL_BASE_URL = @json(route('mahasiswa.lowongan'));
            const POLL_INTERVAL_MS = 5000;

            const gridEl = document.getElementById('latestJobsGrid');
            const syncTextEl = document.getElementById('latestJobsSyncText');
            if (!gridEl) return;

            let lastSignature = @json(
                collect($dashboardData['lowongan_terbaru'] ?? [])
                    ->map(fn ($j) => $j->id . '|' . $j->judul_posisi . '|' . ($j->nama_perusahaan ?? '') . '|' . ($j->isBelumDibuka() ? '1' : '0') . '|' . ($j->updated_at?->toIso8601String() ?? ''))
                    ->implode(',')
            );
            let isFetching = false;

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text ?? '';
                return div.innerHTML;
            }

            function formatJenis(jenis) {
                const teks = String(jenis || '').replace('_', ' ');
                return teks ? teks.charAt(0).toUpperCase() + teks.slice(1) : '-';
            }

            function formatDeadline(dateValue) {
                if (!dateValue) return '';
                const raw = String(dateValue).trim();
                const dateObj = /^\d{4}-\d{2}-\d{2}$/.test(raw)
                    ? new Date(`${raw}T00:00:00+07:00`)
                    : new Date(raw);

                if (Number.isNaN(dateObj.getTime())) return '';

                return dateObj.toLocaleDateString('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                });
            }

            function buildSignature(jobs) {
                return jobs
                    .map(j => `${j.id}|${j.judul_posisi}|${j.nama_perusahaan || ''}|${j.pendaftaran_belum_dibuka ? '1' : '0'}|${j.updated_at || ''}`)
                    .join(',');
            }

            function renderLatestJobs(jobs) {
                if (!Array.isArray(jobs) || jobs.length === 0) {
                    gridEl.innerHTML = `
                        <div class="col-span-full bg-white p-6 rounded-2xl border border-dashed border-slate-200 text-center">
                            <p class="text-xs text-slate-500">
                                Belum ada lowongan aktif terbaru saat ini.
                            </p>
                        </div>
                    `;
                    return;
                }

                gridEl.innerHTML = jobs.map(job => {
                    const detailUrl = job.detail_url || `${DETAIL_BASE_URL}?lowongan_id=${encodeURIComponent(job.id)}`;
                    const namaPerusahaan = job.nama_perusahaan || job.penyedia?.nama_organisasi || 'Mitra KerjaKita';
                    const lokasi = job.lokasi_kota || 'Indonesia';
                    const tipeLokasi = String(job.tipe_lokasi || '-').toUpperCase();
                    const belumDibuka = Boolean(job.pendaftaran_belum_dibuka);
                    const tanggalMulai = formatDeadline(job.tanggal_mulai_pendaftaran);
                    const deadline = formatDeadline(job.tanggal_deadline);
                    const statusPill = belumDibuka
                        ? `<span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Belum Dibuka</span>`
                        : `<span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Pendaftaran Aktif</span>`;

                    return `
                        <div class="bg-white p-5 rounded-2xl border ${belumDibuka ? 'border-amber-200/80' : 'border-slate-200'} shadow-sm hover:border-blue-300 transition flex flex-col justify-between gap-4" data-lowongan-id="${escapeHtml(String(job.id))}">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-bold bg-blue-50 text-blue-700">
                                            ${escapeHtml(formatJenis(job.jenis_pekerjaan))}
                                        </span>
                                        ${statusPill}
                                    </div>
                                    <span class="text-[10px] font-semibold text-slate-500 uppercase">
                                        ${escapeHtml(tipeLokasi)}
                                    </span>
                                </div>

                                <h3 class="text-sm font-bold text-slate-800 leading-snug">
                                    ${escapeHtml(job.judul_posisi)}
                                </h3>

                                <p class="text-xs font-semibold text-slate-600 mt-1">
                                    ${escapeHtml(namaPerusahaan)}
                                </p>

                                <p class="text-[11px] text-slate-500 mt-1">
                                    Lokasi: ${escapeHtml(lokasi)}
                                </p>

                                ${belumDibuka && tanggalMulai ? `
                                    <p class="text-[11px] text-amber-700 font-semibold mt-1.5">
                                        Dibuka: ${escapeHtml(tanggalMulai)}
                                    </p>
                                ` : ''}

                                ${deadline ? `
                                    <p class="text-[11px] text-slate-500 font-medium mt-1">
                                        Deadline: ${escapeHtml(deadline)}
                                    </p>
                                ` : ''}
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-blue-600 truncate">
                                    ${escapeHtml(job.kompensasi || 'Sesuai Kesepakatan')}
                                </span>
                                <a href="${escapeHtml(detailUrl)}"
                                   class="shrink-0 px-3 py-1.5 ${belumDibuka ? 'bg-amber-500 hover:bg-amber-600' : 'bg-blue-600 hover:bg-blue-700'} text-white text-[11px] font-bold rounded-xl transition">
                                    ${belumDibuka ? 'Lihat Detail &rarr;' : 'Lihat Detail / Lamar &rarr;'}
                                </a>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            async function pollLatestJobs() {
                if (isFetching || document.hidden) return;
                isFetching = true;

                try {
                    const response = await fetch(LATEST_JOBS_URL, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) return;
                    const payload = await response.json();
                    if (!payload || !payload.success || !Array.isArray(payload.data)) return;

                    const signature = buildSignature(payload.data);
                    if (signature !== lastSignature) {
                        lastSignature = signature;
                        renderLatestJobs(payload.data);
                    }

                    if (syncTextEl) {
                        const waktu = new Date().toLocaleTimeString('id-ID', {
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                        });
                        syncTextEl.textContent = `Auto-Update Aktif (${waktu})`;
                    }
                } catch (err) {
                    console.error('Gagal memperbarui lowongan terbaru:', err);
                } finally {
                    isFetching = false;
                }
            }

            setInterval(pollLatestJobs, POLL_INTERVAL_MS);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    pollLatestJobs();
                }
            });
        })();
    </script>
    @elseif(Auth::user()->role === 'penyedia')
    <script>
        (function () {
            const SUMMARY_URL = @json(route('penyedia.pelamar.ringkasan'));
            const CREATE_URL = @json(route('penyedia.lowongan.create'));
            const POLL_INTERVAL_MS = 5000;

            const listEl = document.getElementById('penyediaPelamarList');
            const syncTextEl = document.getElementById('penyediaSyncText');
            if (!listEl) return;

            let lastSignature = '';
            let isFetching = false;

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text ?? '';
                return div.innerHTML;
            }

            function renderSummary(data) {
                const setText = (id, text) => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = text;
                };

                setText('statPenyediaTotalPelamar', String(data.total_pelamar ?? 0));
                setText('statPenyediaTerkirim', String(data.pelamar_terkirim ?? 0));
                setText('statPenyediaDitinjau', String((data.pelamar_ditinjau ?? 0) + (data.pelamar_diterima ?? 0)));
                setText('statPenyediaLowonganAktif', String(data.lowongan_aktif ?? 0));
                setText('statPenyediaTotalLowongan', `dari ${data.total_lowongan ?? 0} lowongan`);
                setText('statPenyediaLowonganDitutup', String(data.lowongan_ditutup ?? 0));

                const items = Array.isArray(data.pelamar_per_lowongan) ? data.pelamar_per_lowongan : [];
                if (items.length === 0) {
                    listEl.innerHTML = `
                        <div class="px-6 py-8 text-center">
                            <p class="text-xs text-slate-500 mb-2">Belum ada lowongan yang dipublikasikan.</p>
                            <a href="${escapeHtml(CREATE_URL)}" class="text-xs font-bold text-blue-600 hover:underline">
                                + Buat Lowongan Pertama
                            </a>
                        </div>
                    `;
                    return;
                }

                listEl.innerHTML = items.map(item => {
                    const statusBadge = item.status_aktif
                        ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>'
                        : '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Ditutup</span>';
                    const jumlah = Number(item.jumlah_pelamar || 0);
                    const countBadgeClass = jumlah > 0
                        ? 'bg-indigo-50 text-indigo-700 border border-indigo-200'
                        : 'bg-slate-100 text-slate-500 border border-slate-200';

                    return `
                        <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-slate-50/70 transition" data-penyedia-lowongan-id="${escapeHtml(String(item.id))}">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-slate-800">${escapeHtml(item.judul_posisi)}</p>
                                    ${statusBadge}
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">${escapeHtml(item.nama_perusahaan)}</p>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold ${countBadgeClass}">
                                    ${jumlah} Pelamar
                                </span>
                                <a href="${escapeHtml(item.pelamar_url)}"
                                   class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                                    Lihat Pelamar &rarr;
                                </a>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            async function pollSummary() {
                if (isFetching || document.hidden) return;
                isFetching = true;

                try {
                    const response = await fetch(SUMMARY_URL, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) return;
                    const payload = await response.json();
                    if (!payload || !payload.success || !payload.data) return;

                    const signature = JSON.stringify(payload.data);
                    if (signature !== lastSignature) {
                        lastSignature = signature;
                        renderSummary(payload.data);
                    }

                    if (syncTextEl) {
                        const waktu = new Date().toLocaleTimeString('id-ID', {
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                        });
                        syncTextEl.textContent = `Auto-Update Aktif (${waktu})`;
                    }
                } catch (err) {
                    console.error('Gagal memperbarui jumlah pelamar:', err);
                } finally {
                    isFetching = false;
                }
            }

            setInterval(pollSummary, POLL_INTERVAL_MS);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    pollSummary();
                }
            });
        })();
    </script>
    <script>
        if (window.lucide) {
            lucide.createIcons();
        }
    </script>
    @endif
</body>
</html>