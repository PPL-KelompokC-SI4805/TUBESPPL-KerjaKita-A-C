<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Pelamar - KerjaKita</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .spinner { border: 2px solid rgba(59,130,246,.2); border-radius: 50%; border-top-color: #2563eb; width: 1.5rem; height: 1.5rem; animation: spin .8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col text-slate-800">

    <script>
        window.AUTH_TOKEN = "{{ $apiToken ?? '' }}";
        axios.defaults.headers.common['Authorization'] = `Bearer ${window.AUTH_TOKEN}`;
        axios.defaults.headers.common['Accept'] = 'application/json';
    </script>

    <!-- Navbar -->
    <nav class="bg-white border-b border-slate-200 px-8 py-4 flex justify-between items-center shadow-sm">
        <div class="flex items-center gap-8">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-blue-600 text-white font-bold flex items-center justify-center shadow-md shadow-blue-500/20">KK</div>
                <span class="font-bold text-xl text-slate-800">KerjaKita</span>
            </a>
            <div class="hidden md:flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Beranda</a>
                <a href="{{ route('penyedia.lowongan.index') }}" class="px-3 py-1.5 text-xs font-bold text-blue-600 border-b-2 border-blue-600 transition">Kelola Lowongan</a>
                <a href="{{ route('penyedia.profil') }}" class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 transition">Profil Organisasi</a>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <div class="text-right">
                <p class="text-sm font-bold text-slate-800">{{ Auth::user()->name }}</p>
                <p class="text-[11px] font-semibold text-blue-600 uppercase">{{ Auth::user()->role }}</p>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition">Logout</button>
            </form>
        </div>
    </nav>

    <main class="max-w-6xl w-full mx-auto p-8 flex-1">
        <a href="{{ route('penyedia.lowongan.show', $lowongan->id) }}"
           class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-blue-600 mb-6 transition">
            &larr; Kembali ke Detail Lowongan
        </a>

        <div class="flex flex-wrap items-end justify-between gap-4 mb-6">
            <div>
                <p class="text-[11px] font-bold tracking-widest text-blue-600 uppercase mb-1.5">DAFTAR PELAMAR</p>
                <h1 class="text-2xl font-bold text-slate-800">{{ $lowongan->judul_posisi }}</h1>
                <p id="total-info" class="text-xs text-slate-500 mt-1">Memuat data...</p>
            </div>
            <div>
                <label for="filter-status" class="block text-[11px] font-semibold text-slate-500 mb-1">Filter status</label>
                <select id="filter-status" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold">
                    <option value="">Semua</option>
                    <option value="Terkirim">Terkirim</option>
                    <option value="Diterima">Diterima</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
            </div>
        </div>

        <div id="alert" class="hidden mb-6 p-4 rounded-xl border text-sm font-medium"></div>

        <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div id="loading" class="flex justify-center py-16"><div class="spinner"></div></div>

            <div id="empty" class="hidden text-center py-16 px-6">
                <h3 class="text-base font-bold text-slate-800 mb-1">Belum Ada Pelamar</h3>
                <p class="text-xs text-slate-500">Pelamar yang mengajukan lamaran ke lowongan ini akan tampil di sini.</p>
            </div>

            <div id="table-wrap" class="hidden overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[860px]">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-5">No</th>
                            <th class="py-3.5 px-5">Pelamar</th>
                            <th class="py-3.5 px-5">Kampus / Prodi</th>
                            <th class="py-3.5 px-5">Tanggal Melamar</th>
                            <th class="py-3.5 px-5">Status</th>
                            <th class="py-3.5 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rows" class="divide-y divide-slate-100 text-xs"></tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Modal profil pelamar -->
    <div id="modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between p-6 border-b border-slate-100">
                <div>
                    <p class="text-[11px] font-bold tracking-widest text-blue-600 uppercase mb-1">PROFIL PELAMAR</p>
                    <h2 id="m-nama" class="text-xl font-bold text-slate-800"></h2>
                    <p id="m-email" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button id="m-close" type="button" class="text-slate-400 hover:text-slate-700 text-2xl leading-none" aria-label="Tutup">&times;</button>
            </div>

            <div class="p-6 space-y-5">
                <div id="m-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>

                <div>
                    <h3 class="text-sm font-bold text-slate-800 mb-1">Keahlian</h3>
                    <p id="m-keahlian" class="text-xs text-slate-600 whitespace-pre-line"></p>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 mb-1">Tentang Pelamar</h3>
                    <p id="m-bio" class="text-xs text-slate-600 whitespace-pre-line"></p>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-800 mb-1">Surat Lamaran</h3>
                    <p id="m-surat" class="text-xs text-slate-600 whitespace-pre-line"></p>
                </div>
                <div id="m-portfolio-wrap" class="hidden">
                    <h3 class="text-sm font-bold text-slate-800 mb-1">Portofolio</h3>
                    <a id="m-portfolio" href="#" target="_blank" rel="noopener noreferrer" class="text-xs text-blue-600 hover:underline break-all"></a>
                </div>
            </div>

            <div class="p-6 border-t border-slate-100 flex justify-end gap-3">
                <button id="m-unduh" type="button"
                        class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold transition">
                    Unduh CV (PDF)
                </button>
                <button id="m-tutup2" type="button" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        const LOWONGAN_ID = {{ (int) $lowongan->id }};
        let daftar = [];
        let terpilih = null;

        const $ = (id) => document.getElementById(id);
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const kosong = (v) => (v === null || v === undefined || v === '') ? '-' : v;

        function tampilkanAlert(pesan, ok = false) {
            const el = $('alert');
            el.textContent = pesan;
            el.className = 'mb-6 p-4 rounded-xl border text-sm font-medium ' +
                (ok ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700');
            el.classList.remove('hidden');
            setTimeout(() => el.classList.add('hidden'), 6000);
        }

        function badge(status) {
            const warna = {
                Terkirim: 'bg-blue-50 text-blue-700 border-blue-100',
                Diterima: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                Ditolak:  'bg-red-50 text-red-700 border-red-200',
            }[status] || 'bg-slate-100 text-slate-600 border-slate-200';
            return `<span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold border ${warna}">${esc(status)}</span>`;
        }

        function tanggal(iso) {
            if (!iso) return '-';
            return new Date(iso).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }

        async function muat() {
            $('loading').classList.remove('hidden');
            $('empty').classList.add('hidden');
            $('table-wrap').classList.add('hidden');

            try {
                const status = $('filter-status').value;
                const res = await axios.get(`/api/penyedia/lowongan/${LOWONGAN_ID}/pelamar`, { params: status ? { status } : {} });
                daftar = res.data.data || [];
                $('total-info').textContent = `${res.data.total} pelamar`;
                render();
            } catch (e) {
                $('total-info').textContent = '';
                tampilkanAlert(e.response?.data?.message || 'Gagal memuat daftar pelamar.');
            } finally {
                $('loading').classList.add('hidden');
            }
        }

        function render() {
            if (daftar.length === 0) {
                $('empty').classList.remove('hidden');
                return;
            }
            $('rows').innerHTML = daftar.map((p, i) => `
                <tr class="hover:bg-slate-50/70 transition">
                    <td class="py-4 px-5 text-slate-500 font-medium">${i + 1}</td>
                    <td class="py-4 px-5">
                        <div class="font-bold text-slate-800">${esc(p.mahasiswa.nama_lengkap)}</div>
                        <div class="text-slate-500">${esc(kosong(p.mahasiswa.nim))}</div>
                    </td>
                    <td class="py-4 px-5 text-slate-600">
                        ${esc(kosong(p.mahasiswa.universitas))}<br>
                        <span class="text-slate-500">${esc(kosong(p.mahasiswa.program_studi))}</span>
                    </td>
                    <td class="py-4 px-5 text-slate-600">${tanggal(p.tanggal_lamar)}</td>
                    <td class="py-4 px-5">${badge(p.status_lamaran)}</td>
                    <td class="py-4 px-5">
                        <div class="flex items-center justify-end gap-2 whitespace-nowrap">
                            <button type="button" data-aksi="profil" data-id="${p.id}"
                                    class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold transition">Lihat Profil</button>
                            <button type="button" data-aksi="unduh" data-id="${p.id}" ${p.ada_cv ? '' : 'disabled title="CV tidak tersedia"'}
                                    class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 disabled:opacity-40 disabled:cursor-not-allowed text-white font-semibold transition">Unduh CV</button>
                        </div>
                    </td>
                </tr>`).join('');
            $('table-wrap').classList.remove('hidden');
        }

        function bukaProfil(id) {
            terpilih = daftar.find((p) => p.id === id);
            if (!terpilih) return;
            const m = terpilih.mahasiswa;

            $('m-nama').textContent = m.nama_lengkap;
            $('m-email').textContent = kosong(m.email);

            const item = (label, nilai) => `
                <div class="bg-slate-50 border border-slate-100 p-3 rounded-xl">
                    <span class="block text-[11px] font-semibold text-slate-500 mb-0.5">${esc(label)}</span>
                    <strong class="text-xs font-bold text-slate-800">${esc(kosong(nilai))}</strong>
                </div>`;
            $('m-grid').innerHTML =
                item('NIM', m.nim) + item('Universitas', m.universitas) + item('Fakultas', m.fakultas) +
                item('Program Studi', m.program_studi) + item('Jenjang', m.jenjang) + item('Semester', m.semester) +
                item('Domisili', m.domisili) + item('Ketersediaan Waktu', m.ketersediaan_waktu);

            $('m-keahlian').textContent = kosong(m.keahlian);
            $('m-bio').textContent = kosong(m.bio);
            $('m-surat').textContent = terpilih.surat_lamaran || 'Pelamar tidak menulis surat lamaran.';

            // Hanya http(s) yang dijadikan tautan, supaya tidak ada javascript: URL.
            const aman = m.portfolio_url && /^https?:\/\//i.test(m.portfolio_url);
            $('m-portfolio-wrap').classList.toggle('hidden', !aman);
            if (aman) {
                $('m-portfolio').href = m.portfolio_url;
                $('m-portfolio').textContent = m.portfolio_url;
            }

            $('m-unduh').disabled = !terpilih.ada_cv;
            $('modal').classList.remove('hidden');
        }

        function tutupProfil() {
            $('modal').classList.add('hidden');
            terpilih = null;
        }

        async function unduhCv(id, tombol) {
            const teksAwal = tombol.textContent;
            tombol.disabled = true;
            tombol.textContent = 'Mengunduh...';

            try {
                const res = await axios.get(`/api/penyedia/lamaran/${id}/cv`, { responseType: 'blob' });

                const cd = res.headers['content-disposition'] || '';
                const cocok = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(cd);
                const namaFile = cocok ? decodeURIComponent(cocok[1]) : `CV_pelamar_${id}.pdf`;

                const url = URL.createObjectURL(new Blob([res.data], { type: 'application/pdf' }));
                const a = document.createElement('a');
                a.href = url;
                a.download = namaFile;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);

                tampilkanAlert('CV berhasil diunduh.', true);
            } catch (e) {
                let pesan = 'Gagal mengunduh CV.';
                // Dengan responseType blob, isi error JSON juga berbentuk Blob.
                if (e.response?.data instanceof Blob) {
                    try { pesan = JSON.parse(await e.response.data.text()).message || pesan; } catch (_) {}
                }
                tampilkanAlert(pesan);
            } finally {
                tombol.textContent = teksAwal;
                tombol.disabled = false;
            }
        }

        $('rows').addEventListener('click', (ev) => {
            const btn = ev.target.closest('button[data-aksi]');
            if (!btn) return;
            const id = Number(btn.dataset.id);
            if (btn.dataset.aksi === 'profil') bukaProfil(id);
            if (btn.dataset.aksi === 'unduh') unduhCv(id, btn);
        });
        $('m-unduh').addEventListener('click', (ev) => terpilih && unduhCv(terpilih.id, ev.currentTarget));
        $('m-close').addEventListener('click', tutupProfil);
        $('m-tutup2').addEventListener('click', tutupProfil);
        $('modal').addEventListener('click', (ev) => { if (ev.target === $('modal')) tutupProfil(); });
        document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') tutupProfil(); });
        $('filter-status').addEventListener('change', muat);

        muat();
    </script>
</body>
</html>
