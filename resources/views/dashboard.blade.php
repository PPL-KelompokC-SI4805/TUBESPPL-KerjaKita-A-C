
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KerjaKita - Beranda & Dashboard Statistik</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col">

    <!-- Navbar -->
    <nav class="bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-8 py-4 flex items-center justify-between gap-4">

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
                        {{ Auth::user()->name }}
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
    <main class="max-w-6xl w-full mx-auto p-8 flex-1">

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
                <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold tracking-wide uppercase mb-3">
                    Portal Karir Kampus • KerjaKita
                </span>

                <h1 class="text-2xl font-bold mb-2">
                    Selamat Datang di KerjaKita, {{ Auth::user()->name }}!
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
                            <div class="flex items-center justify-between px-3 py-2 rounded-xl border {{ $item['filled'] ? 'bg-emerald-50/50 border-emerald-100' : 'bg-slate-50 border-slate-200/80' }}">
                                <span class="text-xs font-medium {{ $item['filled'] ? 'text-slate-700' : 'text-slate-500' }}">
                                    {{ $item['label'] }}
                                </span>
                                <span class="text-[11px] font-bold {{ $item['filled'] ? 'text-emerald-600' : 'text-amber-600' }}">
                                    {{ $item['filled'] ? '✓ Lengkap' : 'Belum diisi' }}
                                </span>
                            </div>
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
                                    $isAccepted = $lamaran->status_lamaran === 'Diterima';
                                    $statusBadge = $isAccepted
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : 'bg-blue-50 text-blue-700 border-blue-200';
                                @endphp

                                <div class="p-3 rounded-xl border border-slate-100 bg-slate-50/70 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 truncate">
                                            {{ $lamaran->lowongan->judul_posisi ?? '-' }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 truncate">
                                            {{ $lamaran->created_at ? $lamaran->created_at->format('d M Y') : '-' }}
                                        </p>
                                    </div>

                                    <span class="shrink-0 text-[10px] font-bold px-2.5 py-1 rounded-lg border {{ $statusBadge }}">
                                        {{ $lamaran->status_lamaran }}
                                    </span>
                                </div>
                            @empty
                                <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center">
                                    <p class="text-xs text-slate-500 mb-2">
                                        Anda belum mengajukan lamaran pekerjaan.
                                    </p>
                                    <a href="{{ route('mahasiswa.lowongan') }}" class="text-xs font-bold text-blue-600 hover:underline">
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
        @endif

        <!-- Ringkasan Menu Utama -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

            @if(Auth::user()->role === 'mahasiswa')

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

            @else

                <!-- Kartu 1 Penyedia: Kelola Lowongan -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800 mb-1">Kelola Lowongan</h3>
                        <p class="text-xs text-slate-500 mb-4">
                            Buat lowongan magang atau kerja baru, perbarui detail posisi, dan atur status publikasi lowongan Anda.
                        </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <a href="{{ route('penyedia.lowongan.index') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-700 transition">
                            Daftar Lowongan &rarr;
                        </a>
                        <a href="{{ route('penyedia.lowongan.create') }}" class="inline-flex items-center text-xs font-bold text-emerald-600 hover:text-emerald-700 transition">
                            + Tambah Lowongan
                        </a>
                    </div>
                </div>

                <!-- Kartu 2 Penyedia: Kelola Pelamar -->
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-slate-800 mb-1">Kelola Pelamar</h3>
                        <p class="text-xs text-slate-500 mb-4">
                            Tinjau daftar kandidat mahasiswa yang melamar, unduh CV, dan kelola seleksi pada setiap lowongan.
                        </p>
                    </div>

                    <div class="pt-3 border-t border-slate-100">
                        <a href="{{ route('penyedia.lowongan.index') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-700 transition">
                            Lihat Pelamar per Lowongan &rarr;
                        </a>
                    </div>
                </div>

                <!-- Kartu 3 Penyedia: Profil Akun -->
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
                        <a href="{{ route('penyedia.profil') }}" class="inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-700 transition">
                            Kelola Profil Organisasi &rarr;
                        </a>
                    </div>
                </div>

            @endif
        </div>
    </main>
</body>
</html>