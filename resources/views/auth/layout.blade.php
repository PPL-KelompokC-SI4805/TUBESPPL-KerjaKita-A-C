<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KerjaKita - @yield('title')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen">
    <div class="min-h-screen grid lg:grid-cols-2">

        <!-- Panel branding (hanya tampil di layar besar) -->
        <aside class="hidden lg:flex flex-col justify-between bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 text-white p-12 relative overflow-hidden">
            <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-32 -left-20 w-96 h-96 rounded-full bg-white/5"></div>

            <div class="relative flex items-center gap-3">
                <span class="w-12 h-12 rounded-2xl bg-white flex items-center justify-center shadow-lg">
                    <img src="{{ asset('images/kerjakita-icon.png') }}" alt="" class="h-9 w-9 object-contain">
                </span>
                <span class="text-xl font-extrabold tracking-tight">KerjaKita</span>
            </div>

            <div class="relative max-w-md">
                <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold tracking-wide uppercase mb-4">
                    Portal Karir Kampus
                </span>
                <h2 class="text-3xl font-bold leading-tight mb-4">
                    @yield('panel_title', 'Satu langkah lebih dekat ke karier impian Anda.')
                </h2>
                <p class="text-sm text-blue-100 mb-8">
                    @yield('panel_subtitle', 'Temukan magang dan lowongan kerja yang sesuai keahlian, atau temukan talenta mahasiswa terbaik untuk organisasi Anda.')
                </p>

                <ul class="space-y-3 text-sm">
                    @foreach ([
                        'Lowongan magang & kerja khusus mahasiswa',
                        'Profil, CV, dan transkrip dalam satu tempat',
                        'Pantau status lamaran secara real-time',
                    ] as $keunggulan)
                        <li class="flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full bg-emerald-400/90 text-emerald-950 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            {{ $keunggulan }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-xs text-blue-200">&copy; {{ date('Y') }} KerjaKita &middot; Kelompok A-C</p>
        </aside>

        <!-- Area form -->
        <main class="flex items-center justify-center p-4 sm:p-8">
            <div class="w-full @yield('card_width', 'max-w-md') bg-white rounded-2xl shadow-lg p-8 border border-slate-200">
                @yield('content')

                <div class="mt-4 pt-4 border-t border-slate-100 text-center">
                    <a href="{{ route('bantuan') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-blue-600 transition">
                        <span>?</span> Pusat Bantuan & Panduan Registrasi / Kemitraan
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Tampilkan / sembunyikan kata sandi
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const input = document.getElementById(btn.dataset.togglePassword);
                const tampil = input.type === 'password';
                input.type = tampil ? 'text' : 'password';
                btn.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                btn.querySelector('[data-icon="show"]').classList.toggle('hidden', tampil);
                btn.querySelector('[data-icon="hide"]').classList.toggle('hidden', !tampil);
            });
        });

        // Indikator kekuatan kata sandi
        document.querySelectorAll('[data-strength-for]').forEach(function (meter) {
            const input = document.getElementById(meter.dataset.strengthFor);
            const bars = meter.querySelectorAll('[data-bar]');
            const label = meter.querySelector('[data-label]');
            const tingkat = [
                { teks: 'Terlalu pendek', warna: 'bg-red-500' },
                { teks: 'Lemah', warna: 'bg-red-500' },
                { teks: 'Sedang', warna: 'bg-amber-500' },
                { teks: 'Kuat', warna: 'bg-emerald-500' },
                { teks: 'Sangat kuat', warna: 'bg-emerald-600' },
            ];

            input.addEventListener('input', function () {
                const v = input.value;
                let skor = 0;
                if (v.length >= 8) {
                    skor = 1;
                    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) skor++;
                    if (/\d/.test(v)) skor++;
                    if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) skor++;
                }
                meter.classList.toggle('hidden', v.length === 0);
                bars.forEach(function (bar, i) {
                    bar.className = 'h-1.5 flex-1 rounded-full ' + (i < Math.max(skor, 1) ? tingkat[skor].warna : 'bg-slate-200');
                });
                label.textContent = tingkat[skor].teks;
                label.dataset.level = skor;
            });
        });

        // Cek konfirmasi kata sandi
        document.querySelectorAll('[data-match-for]').forEach(function (info) {
            const asli = document.getElementById(info.dataset.matchFor);
            const konfirmasi = document.getElementById(info.dataset.matchInput);
            function cek() {
                if (!konfirmasi.value) { info.classList.add('hidden'); return; }
                const cocok = konfirmasi.value === asli.value;
                info.classList.remove('hidden');
                info.textContent = cocok ? '✓ Kata sandi cocok' : '✗ Kata sandi belum cocok';
                info.className = 'text-[11px] mt-1 font-semibold ' + (cocok ? 'text-emerald-600' : 'text-red-500');
            }
            asli.addEventListener('input', cek);
            konfirmasi.addEventListener('input', cek);
        });

        // Cegah klik ganda: tombol berubah menjadi "Memproses..."
        document.querySelectorAll('form[data-loading]').forEach(function (form) {
            form.addEventListener('submit', function () {
                const btn = form.querySelector('button[type="submit"]');
                btn.disabled = true;
                btn.classList.add('opacity-70', 'cursor-not-allowed');
                btn.textContent = 'Memproses...';
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
