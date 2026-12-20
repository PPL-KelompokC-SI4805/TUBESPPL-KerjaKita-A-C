<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KerjaKita - Pusat Bantuan & Panduan Kemitraan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col">
    <!-- Navbar (Menyesuaikan status login pengguna) -->
  <nav class="bg-white border-b border-slate-200 px-8 py-4 flex justify-between items-center shadow-sm">
    <div class="flex items-center gap-5">
        <a href="{{ route('dashboard') }}" class="flex items-center">
            <img
                src="{{ asset('images/kerjakita-icon.png') }}"
                alt="Logo KerjaKita"
                class="w-9 h-9 object-contain"
            >
        </a>
            @auth
                @if(Auth::user()->role === 'mahasiswa')
                <div class="hidden md:flex items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Dashboard</a>
                    <a href="{{ route('mahasiswa.lowongan') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Cari Lowongan</a>
                    <a href="{{ route('mahasiswa.lowongan_tersimpan') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Lowongan Tersimpan</a>
                    <a href="{{ route('mahasiswa.lamaran') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Riwayat Lamaran</a>
                    <a href="{{ route('mahasiswa.profil') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Profil Mahasiswa</a>
                    <a href="{{ route('bantuan') }}" class="px-3 py-1.5 text-xs font-bold text-blue-600 border-b-2 border-blue-600 transition">Bantuan & Panduan</a>
                </div>
                @else
                <div class="hidden md:flex items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Beranda</a>
                    <a href="{{ route('penyedia.lowongan.index') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Kelola Lowongan</a>
                    <a href="{{ route('penyedia.profil') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Profil Organisasi</a>
                    <a href="{{ route('bantuan') }}" class="px-3 py-1.5 text-xs font-bold text-blue-600 border-b-2 border-blue-600 transition">Bantuan & Kemitraan</a>
                </div>
                @endif
            @endauth
        </div>

        <div class="flex items-center gap-3">
            @auth
                <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                    &larr; Kembali ke Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-blue-600 transition">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                    Daftar Akun
                </a>
            @endauth
        </div>
    </nav>

    <!-- Hero & Search Bar Pusat Bantuan -->
    <header class="bg-gradient-to-r from-blue-600 to-indigo-700 text-white py-12 px-6">
        <div class="max-w-4xl mx-auto text-center">
            <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold tracking-wide uppercase mb-3">
                Modul M7 • Informasi & Bantuan KerjaKita
            </span>
            <h1 class="text-2xl md:text-3xl font-bold mb-2">Pusat Bantuan & Panduan Registrasi / Kemitraan</h1>
            <p class="text-sm text-blue-100 max-w-2xl mx-auto mb-6">
                Temukan panduan lengkap pendaftaran akun penyedia lowongan (mitra perusahaan/UMKM), registrasi mahasiswa, pengelolaan lowongan, hingga pertanyaan yang sering diajukan.
            </p>

            <!-- Kotak Pencarian Topik Bantuan -->
            <div class="max-w-xl mx-auto relative">
                <input type="text" id="faq-search" placeholder="Cari topik bantuan (misal: kemitraan, registrasi penyedia, upload CV, seleksi)..."
                    autocomplete="off" aria-label="Cari topik bantuan"
                    class="w-full pl-4 pr-20 py-3.5 rounded-2xl text-sm text-slate-800 bg-white shadow-lg focus:ring-4 focus:ring-blue-400/40 outline-none">
                <button type="button" id="faq-search-clear" aria-label="Hapus pencarian"
                    class="hidden absolute right-11 top-2.5 w-8 h-8 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 text-lg leading-none transition">&times;</button>
                <kbd id="faq-search-hint" class="absolute right-4 top-3.5 px-1.5 py-0.5 rounded-md border border-slate-200 bg-slate-50 text-[10px] font-bold text-slate-400" title="Tekan / untuk mencari">/</kbd>
            </div>
        </div>
    </header>

    <!-- Konten Utama -->
    <main class="max-w-5xl w-full mx-auto p-6 md:p-8 flex-1 space-y-10">
        <!-- Bagian 1: Panduan Langkah demi Langkah (Tab Switcher Penyedia vs Mahasiswa) -->
        <section class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 md:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Alur & Panduan Penggunaan Platform</h2>
                    <p class="text-xs text-slate-500">Pilih peran pengguna untuk melihat langkah registrasi dan penggunaan fitur.</p>
                </div>

                <!-- Tab Switcher -->
                <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200 self-start">
                    <button type="button" id="tab-penyedia" onclick="switchGuideTab('penyedia')"
                        class="px-4 py-2 rounded-lg text-xs font-bold bg-blue-600 text-white shadow-sm transition">
                        Panduan Penyedia (Mitra)
                    </button>
                    <button type="button" id="tab-mahasiswa" onclick="switchGuideTab('mahasiswa')"
                        class="px-4 py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition">
                        Panduan Mahasiswa
                    </button>
                </div>
            </div>

            <!-- Konten Tab 1: Panduan Kemitraan & Registrasi Penyedia -->
            <div id="guide-penyedia" class="mt-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-100">
                        <span class="w-7 h-7 rounded-lg bg-blue-600 text-white text-xs font-bold flex items-center justify-center mb-3">1</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Registrasi Akun Mitra</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Buka halaman Daftar, pilih peran <strong>Penyedia Lowongan</strong>, lalu isi email resmi organisasi dan kata sandi.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-100">
                        <span class="w-7 h-7 rounded-lg bg-blue-600 text-white text-xs font-bold flex items-center justify-center mb-3">2</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Lengkapi Profil Organisasi</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Masuk ke menu <strong>Profil Organisasi</strong> untuk mengisi bidang usaha, deskripsi, alamat, kontak, dan mengunggah logo instansi.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-100">
                        <span class="w-7 h-7 rounded-lg bg-blue-600 text-white text-xs font-bold flex items-center justify-center mb-3">3</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Publikasi Lowongan</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Klik <strong>+ Tambah Lowongan</strong>, tentukan kategori, jenis kerja (magang/freelance/paruh waktu), lokasi, dan kompensasi.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-100">
                        <span class="w-7 h-7 rounded-lg bg-blue-600 text-white text-xs font-bold flex items-center justify-center mb-3">4</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Tinjau Pelamar & Unduh CV</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Pantau pelamar masuk per lowongan, unduh berkas CV PDF mahasiswa, dan hubungi kandidat terpilih untuk proses seleksi lanjutan.</p>
                    </div>
                </div>
            </div>

            <!-- Konten Tab 2: Panduan Registrasi & Melamar Mahasiswa -->
            <div id="guide-mahasiswa" class="mt-6 hidden">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-100">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white text-xs font-bold flex items-center justify-center mb-3">1</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Daftar Akun Mahasiswa</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Registrasi dengan peran <strong>Mahasiswa</strong> menggunakan email aktif Anda untuk membuka akses portal karir kampus.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-100">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white text-xs font-bold flex items-center justify-center mb-3">2</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Lengkapi Profil & Berkas</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Isi NIM, universitas, program studi, keahlian, ketersediaan waktu, serta unggah CV PDF, Transkrip Nilai, dan link portofolio.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-100">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white text-xs font-bold flex items-center justify-center mb-3">3</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Cari & Simpan Lowongan</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Gunakan filter kategori, jenis pekerjaan, dan lokasi pada menu <strong>Cari Lowongan</strong>, atau simpan lowongan dengan catatan pribadi.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-100">
                        <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white text-xs font-bold flex items-center justify-center mb-3">4</span>
                        <h3 class="font-bold text-slate-800 text-sm mb-1">Ajukan & Pantau Lamaran</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Kirim lamaran menggunakan CV profil Anda dan pantau riwayatnya di halaman <strong>Riwayat Lamaran</strong> maupun <strong>Dashboard</strong>.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Bagian 2: Kategori & Daftar Pertanyaan Umum (FAQ Interaktif) -->
        <section>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Pertanyaan yang Sering Diajukan (FAQ)</h2>
                    <p class="text-xs text-slate-500">Klik pertanyaan di bawah untuk membaca penjelasan lengkap.</p>
                    <p id="faq-count" class="text-[11px] font-semibold text-blue-600 mt-1" aria-live="polite">Menampilkan 5 dari 5 topik</p>
                </div>

                <!-- Filter Kategori FAQ -->
                <div class="flex flex-wrap gap-2">
                    <button type="button" onclick="filterFaqCategory('all', this)" class="faq-cat-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white transition">
                        Semua
                    </button>
                    <button type="button" onclick="filterFaqCategory('kemitraan', this)" class="faq-cat-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-600 hover:border-blue-400 transition">
                        Kemitraan & Penyedia
                    </button>
                    <button type="button" onclick="filterFaqCategory('registrasi', this)" class="faq-cat-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-600 hover:border-blue-400 transition">
                        Registrasi & Akun
                    </button>
                    <button type="button" onclick="filterFaqCategory('lamaran', this)" class="faq-cat-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-600 hover:border-blue-400 transition">
                        Berkas & Lamaran
                    </button>
                </div>
            </div>

            <div id="faq-list" class="space-y-3">
                <!-- FAQ 1 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" data-category="kemitraan">
                    <button type="button" onclick="toggleFaq(this)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 transition">
                        <div>
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-50 text-blue-600 mb-1">Kemitraan & Penyedia</span>
                            <h3 class="text-sm font-bold text-slate-800">Bagaimana cara perusahaan atau UMKM bermitra dan memasang lowongan di KerjaKita?</h3>
                        </div>
                        <span class="faq-icon text-slate-400 font-bold text-lg">+</span>
                    </button>
                    <div class="faq-answer hidden px-6 pb-5 pt-1 text-xs text-slate-600 leading-relaxed border-t border-slate-100">
                        Perusahaan, startup, maupun UMKM dapat mendaftar langsung melalui halaman <strong>Daftar Akun</strong> dengan memilih peran <strong>Penyedia Lowongan</strong>. Setelah masuk, lengkapi data organisasi (nama instansi, bidang usaha, alamat, kontak, dan logo), lalu Anda dapat langsung mempublikasikan lowongan magang, freelance, maupun paruh waktu secara gratis tanpa biaya kemitraan awal.
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" data-category="kemitraan">
                    <button type="button" onclick="toggleFaq(this)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 transition">
                        <div>
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-50 text-blue-600 mb-1">Kemitraan & Penyedia</span>
                            <h3 class="text-sm font-bold text-slate-800">Bagaimana alur peninjauan pelamar dan proses seleksi oleh mitra penyedia?</h3>
                        </div>
                        <span class="faq-icon text-slate-400 font-bold text-lg">+</span>
                    </button>
                    <div class="faq-answer hidden px-6 pb-5 pt-1 text-xs text-slate-600 leading-relaxed border-t border-slate-100">
                        Seluruh lamaran yang masuk pada lowongan Anda terangkum di menu <strong>Kelola Lowongan &rarr; Lihat Pelamar</strong>. Mitra dapat meninjau profil akademik, membaca surat lamaran, dan mengunduh salinan (snapshot) CV PDF pelamar. Sesuai batasan sistem KerjaKita, proses wawancara dan keputusan seleksi lanjutan dilakukan langsung oleh pihak mitra melalui kontak pelamar.
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" data-category="registrasi">
                    <button type="button" onclick="toggleFaq(this)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 transition">
                        <div>
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-indigo-50 text-indigo-600 mb-1">Registrasi & Akun</span>
                            <h3 class="text-sm font-bold text-slate-800">Apakah satu akun dapat digunakan sebagai Mahasiswa sekaligus Penyedia Lowongan?</h3>
                        </div>
                        <span class="faq-icon text-slate-400 font-bold text-lg">+</span>
                    </button>
                    <div class="faq-answer hidden px-6 pb-5 pt-1 text-xs text-slate-600 leading-relaxed border-t border-slate-100">
                        Tidak. Setiap alamat email yang didaftarkan pada KerjaKita terikat pada satu peran khusus (<strong>Mahasiswa</strong> atau <strong>Penyedia Lowongan</strong>) untuk menjaga pemisahan hak akses (RBAC) dan keamanan data profil. Jika Anda ingin menggunakan kedua peran tersebut, silakan mendaftar menggunakan alamat email yang berbeda.
                    </div>
                </div>

                <!-- FAQ 4 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" data-category="lamaran">
                    <button type="button" onclick="toggleFaq(this)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 transition">
                        <div>
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-50 text-emerald-600 mb-1">Berkas & Lamaran</span>
                            <h3 class="text-sm font-bold text-slate-800">Apa ketentuan format berkas CV dan Transkrip Nilai yang dapat diunggah mahasiswa?</h3>
                        </div>
                        <span class="faq-icon text-slate-400 font-bold text-lg">+</span>
                    </button>
                    <div class="faq-answer hidden px-6 pb-5 pt-1 text-xs text-slate-600 leading-relaxed border-t border-slate-100">
                        Berkas CV dan Transkrip Nilai wajib menggunakan format dokumen <strong>PDF (.pdf)</strong> dengan ukuran maksimal <strong>2 MB</strong> per berkas. Saat mahasiswa mengajukan lamaran, sistem secara otomatis menyimpan salinan (snapshot) CV saat itu sehingga perubahan CV di kemudian hari tidak memengaruhi berkas yang sudah diterima mitra.
                    </div>
                </div>

                <!-- FAQ 5 -->
                <div class="faq-item bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" data-category="lamaran">
                    <button type="button" onclick="toggleFaq(this)" class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 hover:bg-slate-50 transition">
                        <div>
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-emerald-50 text-emerald-600 mb-1">Berkas & Lamaran</span>
                            <h3 class="text-sm font-bold text-slate-800">Dapatkah mahasiswa mengubah surat lamaran atau membatalkan lamaran yang sudah dikirim?</h3>
                        </div>
                        <span class="faq-icon text-slate-400 font-bold text-lg">+</span>
                    </button>
                    <div class="faq-answer hidden px-6 pb-5 pt-1 text-xs text-slate-600 leading-relaxed border-t border-slate-100">
                        Ya. Mahasiswa dapat memperbarui isi surat lamaran maupun membatalkan lamaran melalui halaman <strong>Riwayat Lamaran</strong> selama status lowongan terkait masih dibuka (aktif) oleh penyedia. Jika lowongan sudah ditutup oleh penyedia, pengajuan lamaran tidak dapat diubah maupun dibatalkan.
                    </div>
                </div>
            </div>

            <!-- State Kosong Jika Pencarian Tidak Ditemukan -->
            <div id="faq-empty" class="hidden bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center mt-4">
                <p class="text-sm font-bold text-slate-700 mb-1">Topik bantuan tidak ditemukan</p>
                <p class="text-xs text-slate-500">Coba gunakan kata kunci lain atau pilih kategori <strong>Semua</strong>.</p>
            </div>
        </section>

        <!-- Bagian 3: Banner Kontak Kemitraan -->
        <section class="bg-slate-900 text-white rounded-3xl p-6 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div>
                <h3 class="text-base font-bold mb-1">Siap Bergabung Bersama Ekosistem Karir KerjaKita?</h3>
                <p class="text-xs text-slate-300 max-w-xl">
                    Daftarkan organisasi Anda sebagai mitra penyedia lowongan atau mulai lengkapi profil mahasiswa Anda hari ini.
                </p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                @guest
                    <a href="{{ route('register') }}" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl transition">
                        Daftar Sekarang &rarr;
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl transition">
                        Ke Dashboard Utama &rarr;
                    </a>
                @endguest
            </div>
        </section>
    </main>

    <footer class="bg-white border-t border-slate-200 py-5 px-8 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} KerjaKita — Platform Lowongan Kerja & Magang Mahasiswa.
    </footer>

    <!-- Tombol Kembali ke Atas -->
    <button type="button" id="back-to-top" aria-label="Kembali ke atas"
        onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
        class="fixed bottom-6 right-6 z-40 w-11 h-11 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-600/30 flex items-center justify-center transition opacity-0 pointer-events-none translate-y-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5"/>
        </svg>
    </button>

    <script>
        let currentCategory = 'all';

        function switchGuideTab(role) {
            const guidePenyedia = document.getElementById('guide-penyedia');
            const guideMahasiswa = document.getElementById('guide-mahasiswa');
            const tabPenyedia = document.getElementById('tab-penyedia');
            const tabMahasiswa = document.getElementById('tab-mahasiswa');

            if (role === 'penyedia') {
                guidePenyedia.classList.remove('hidden');
                guideMahasiswa.classList.add('hidden');
                tabPenyedia.className = 'px-4 py-2 rounded-lg text-xs font-bold bg-blue-600 text-white shadow-sm transition';
                tabMahasiswa.className = 'px-4 py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition';
            } else {
                guideMahasiswa.classList.remove('hidden');
                guidePenyedia.classList.add('hidden');
                tabMahasiswa.className = 'px-4 py-2 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow-sm transition';
                tabPenyedia.className = 'px-4 py-2 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900 transition';
            }
        }

        function toggleFaq(btn) {
            const item = btn.closest('.faq-item');
            const answer = item.querySelector('.faq-answer');
            const icon = item.querySelector('.faq-icon');
            const isHidden = answer.classList.contains('hidden');

            answer.classList.toggle('hidden');
            icon.textContent = isHidden ? '−' : '+';
        }

        function filterFaqCategory(category, btnEl) {
            currentCategory = category;
            document.querySelectorAll('.faq-cat-btn').forEach(btn => {
                btn.className = 'faq-cat-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-600 hover:border-blue-400 transition';
            });
            btnEl.className = 'faq-cat-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-blue-600 text-white transition';
            applyFaqFilter();
        }

        // Hapus semua highlight <mark> sebelumnya
        function clearHighlights(root) {
            root.querySelectorAll('mark.faq-highlight').forEach(mark => {
                mark.replaceWith(document.createTextNode(mark.textContent));
            });
            root.normalize();
        }

        // Tandai kata kunci di dalam teks FAQ (hanya node teks, aman dari HTML)
        function highlightKeyword(root, keyword) {
            const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
            const nodes = [];
            while (walker.nextNode()) {
                if (walker.currentNode.nodeValue.toLowerCase().includes(keyword)) {
                    nodes.push(walker.currentNode);
                }
            }

            nodes.forEach(node => {
                const text = node.nodeValue;
                const lower = text.toLowerCase();
                const fragment = document.createDocumentFragment();
                let start = 0;
                let idx;
                while ((idx = lower.indexOf(keyword, start)) !== -1) {
                    fragment.appendChild(document.createTextNode(text.slice(start, idx)));
                    const mark = document.createElement('mark');
                    mark.className = 'faq-highlight bg-yellow-200 text-slate-900 rounded px-0.5';
                    mark.textContent = text.slice(idx, idx + keyword.length);
                    fragment.appendChild(mark);
                    start = idx + keyword.length;
                }
                fragment.appendChild(document.createTextNode(text.slice(start)));
                node.replaceWith(fragment);
            });
        }

        function setFaqOpen(item, open) {
            item.querySelector('.faq-answer').classList.toggle('hidden', !open);
            item.querySelector('.faq-icon').textContent = open ? '−' : '+';
        }

        function applyFaqFilter() {
            const searchInput = document.getElementById('faq-search');
            const keyword = searchInput.value.toLowerCase().replace(/\s+/g, ' ').trim();
            const items = document.querySelectorAll('.faq-item');
            let visibleCount = 0;

            items.forEach(item => {
                clearHighlights(item);

                // textContent ikut membaca jawaban yang sedang tertutup (innerText tidak)
                const cat = item.getAttribute('data-category');
                const text = item.textContent.toLowerCase().replace(/\s+/g, ' ');
                const answerText = item.querySelector('.faq-answer').textContent.toLowerCase().replace(/\s+/g, ' ');
                const questionText = item.querySelector('button').textContent.toLowerCase().replace(/\s+/g, ' ');
                const matchCat = currentCategory === 'all' || cat === currentCategory;
                const matchKeyword = !keyword || text.includes(keyword);

                if (matchCat && matchKeyword) {
                    item.classList.remove('hidden');
                    visibleCount++;

                    if (keyword) {
                        highlightKeyword(item, keyword);
                        // Kata kunci hanya ada di jawaban: buka otomatis agar langsung terlihat
                        if (answerText.includes(keyword) && !questionText.includes(keyword)) {
                            item.dataset.autoOpen = '1';
                            setFaqOpen(item, true);
                        }
                    }
                } else {
                    item.classList.add('hidden');
                }

                // Tutup kembali FAQ yang tadi dibuka otomatis jika pencarian dihapus
                if (!keyword && item.dataset.autoOpen === '1') {
                    delete item.dataset.autoOpen;
                    setFaqOpen(item, false);
                }
            });

            document.getElementById('faq-empty').classList.toggle('hidden', visibleCount > 0);
            document.getElementById('faq-count').textContent = `Menampilkan ${visibleCount} dari ${items.length} topik`;
            document.getElementById('faq-search-clear').classList.toggle('hidden', searchInput.value === '');
            document.getElementById('faq-search-hint').classList.toggle('hidden', searchInput.value !== '');
        }

        document.getElementById('faq-search').addEventListener('input', applyFaqFilter);

        // Tombol x untuk mengosongkan pencarian
        document.getElementById('faq-search-clear').addEventListener('click', function () {
            const input = document.getElementById('faq-search');
            input.value = '';
            applyFaqFilter();
            input.focus();
        });

        // Pintasan keyboard: "/" fokus ke pencarian, Esc mengosongkannya
        document.addEventListener('keydown', function (e) {
            const input = document.getElementById('faq-search');
            const sedangMengetik = ['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName);
            if (e.key === '/' && !sedangMengetik) {
                e.preventDefault();
                input.focus();
            } else if (e.key === 'Escape' && document.activeElement === input && input.value) {
                input.value = '';
                applyFaqFilter();
            }
        });

        // Tampilkan tombol kembali ke atas setelah halaman digulir
        const backToTop = document.getElementById('back-to-top');
        window.addEventListener('scroll', function () {
            const tampil = window.scrollY > 400;
            backToTop.classList.toggle('opacity-0', !tampil);
            backToTop.classList.toggle('pointer-events-none', !tampil);
            backToTop.classList.toggle('translate-y-2', !tampil);
        }, { passive: true });
    </script>
</body>
</html>