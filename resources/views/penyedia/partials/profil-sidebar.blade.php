@php
    $cardShellClass = 'overflow-hidden bg-gradient-to-br from-white via-blue-50/35 to-indigo-50/45 rounded-3xl border border-blue-100/90 shadow-md shadow-blue-900/5';
    $cardHeaderClass = 'px-4 sm:px-6 pt-5 pb-4 bg-gradient-to-r from-blue-50/80 via-sky-50/40 to-indigo-50/60 border-b border-blue-100/80';
@endphp

<!-- PANEL KANAN: Kelola Logo, Kelengkapan Profil, Pratinjau & Tips -->
<div class="lg:col-span-5 space-y-6 min-w-0">

    <!-- 1. Kartu Kelola Logo -->
    <div class="{{ $cardShellClass }}">
        <div class="h-1 w-full bg-gradient-to-r from-blue-600 via-sky-500 to-cyan-400"></div>
        <div class="{{ $cardHeaderClass }} flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-sky-500 text-white flex items-center justify-center shrink-0 shadow-sm shadow-blue-600/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-slate-900">Kelola Logo</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Tampil pada profil dan lowongan Anda.</p>
            </div>
        </div>

        <div class="p-6">
            <!-- Input File Tersembunyi -->
            <input type="file" id="logoFileInput" accept="image/png,image/jpeg" class="hidden">

            <!-- Status 1: Preview Logo Sebelum Disimpan (Draft) -->
            <div id="logoDraftState" class="hidden space-y-4">
                <div class="p-4 rounded-2xl bg-gradient-to-br from-blue-50/80 to-indigo-50/70 border border-blue-200 flex flex-col items-center justify-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700">
                        Pratinjau Sebelum Disimpan
                    </span>
                    <img id="logoDraftPreview" src="" alt="Pratinjau logo sebelum disimpan" class="max-h-36 max-w-full rounded-xl object-contain bg-white p-1.5 border border-slate-200 shadow-sm">
                    <p id="logoDraftMeta" class="text-[11px] text-slate-600 font-medium text-center truncate max-w-full"></p>
                    <label id="logoCropToggleWrap" class="hidden inline-flex items-center gap-2 text-[11px] font-semibold text-blue-800 bg-white/90 px-3 py-1.5 rounded-xl border border-blue-200 cursor-pointer select-none">
                        <input type="checkbox" id="chkCropSquareLogo" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Potong rasio 1:1 (Persegi)</span>
                    </label>
                    <div id="logoDraftShapePreview" class="w-full pt-2.5 mt-0.5 border-t border-blue-200/70">
                        <p class="text-[10px] font-semibold text-slate-500 text-center mb-2">Pratinjau Bentuk Logo</p>
                        <div class="flex items-center justify-center gap-6">
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-12 h-12 rounded-xl bg-white border border-blue-200 p-1 flex items-center justify-center overflow-hidden shadow-xs">
                                    <img id="logoDraftSquarePreview" src="" alt="Pratinjau logo bentuk persegi" class="w-full h-full object-contain">
                                </div>
                                <span class="text-[10px] text-slate-500">Persegi</span>
                            </div>
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-12 h-12 rounded-full bg-white border border-blue-200 p-1 flex items-center justify-center overflow-hidden shadow-xs">
                                    <img id="logoDraftCirclePreview" src="" alt="Pratinjau logo bentuk lingkaran" class="w-full h-full object-contain">
                                </div>
                                <span class="text-[10px] text-slate-500">Lingkaran</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" id="btnCancelLogoDraft"
                        class="w-full py-2.5 px-4 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 transition text-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        Batal
                    </button>
                    <button type="button" id="btnSaveLogoDraft"
                        class="w-full py-2.5 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm shadow-blue-600/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        <span id="uploadLogoSpinner" class="spinner hidden" aria-hidden="true"></span>
                        <span id="uploadLogoBtnText">Simpan Logo</span>
                    </button>
                </div>
            </div>

            <!-- Status 2: Logo Tersimpan & Aktif -->
            <div id="logoActiveState" data-logo-drop-target class="hidden space-y-4 rounded-2xl transition">
                <div class="p-4 rounded-2xl bg-white/90 border border-blue-100 flex flex-col items-center justify-center gap-3 shadow-sm">
                    <img id="logoPreview" src="" alt="Logo organisasi"
                        onerror="this.onerror=null;this.src='{{ asset('images/kerjakita-icon.png') }}';"
                        class="max-h-36 max-w-full rounded-xl object-contain">
                    <div id="logoActiveShapePreview" class="w-full pt-2.5 border-t border-slate-100">
                        <p class="text-[10px] font-semibold text-slate-500 text-center mb-2">Tampilan Bentuk Logo</p>
                        <div class="flex items-center justify-center gap-6">
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-11 h-11 rounded-xl bg-slate-50 border border-blue-100 p-1 flex items-center justify-center overflow-hidden">
                                    <img id="logoActiveSquarePreview" src="" alt="Tampilan logo bentuk persegi"
                                        onerror="this.onerror=null;this.src='{{ asset('images/kerjakita-icon.png') }}';"
                                        class="w-full h-full object-contain">
                                </div>
                                <span class="text-[10px] text-slate-500">Persegi</span>
                            </div>
                            <div class="flex flex-col items-center gap-1">
                                <div class="w-11 h-11 rounded-full bg-slate-50 border border-blue-100 p-1 flex items-center justify-center overflow-hidden">
                                    <img id="logoActiveCirclePreview" src="" alt="Tampilan logo bentuk lingkaran"
                                        onerror="this.onerror=null;this.src='{{ asset('images/kerjakita-icon.png') }}';"
                                        class="w-full h-full object-contain">
                                </div>
                                <span class="text-[10px] text-slate-500">Lingkaran</span>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500 text-center">Seret &amp; lepas gambar baru ke area ini atau klik Ganti Logo.</p>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <button type="button" id="btnTriggerChangeLogo"
                        class="w-full py-2.5 px-4 bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs rounded-xl transition text-center border border-blue-200 shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        Ganti Logo
                    </button>

                    <button type="button" id="btnOpenDeleteLogo"
                        class="w-full py-2.5 px-4 bg-white hover:bg-red-50 text-red-700 font-bold text-xs rounded-xl transition text-center border border-red-200 shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">
                        Hapus Logo
                    </button>
                </div>
            </div>

            <!-- Status 3: Belum Ada Logo (Logo Default KerjaKita & Dropzone Drag & Drop) -->
            <div id="logoEmptyState" class="space-y-3.5">
                <div id="logoDefaultInfo" class="flex items-center gap-3 p-3 rounded-2xl bg-white/90 border border-blue-100 shadow-xs">
                    <div class="w-11 h-11 rounded-xl bg-blue-50/70 border border-blue-100 p-1.5 flex items-center justify-center shrink-0 overflow-hidden">
                        <img id="logoDefaultPreview" src="{{ asset('images/kerjakita-icon.png') }}" alt="Logo default KerjaKita" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800">Logo Default KerjaKita</p>
                        <p class="text-[11px] text-slate-500 leading-snug mt-0.5">Tampil pada lowongan hingga Anda mengunggah logo organisasi.</p>
                    </div>
                </div>
                <div id="logoDropzone" data-logo-drop-target role="button" tabindex="0" aria-label="Seret dan lepas atau pilih file gambar logo organisasi berformat JPG atau PNG maksimal 2 MB"
                    class="border-2 border-dashed border-blue-200/90 hover:border-blue-400 bg-white/85 hover:bg-blue-50/60 rounded-2xl p-6 text-center cursor-pointer transition group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100 text-blue-600 flex items-center justify-center mx-auto mb-3 shadow-sm group-hover:scale-105 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-slate-800">Unggah Logo Organisasi</p>
                    <p class="text-[11px] text-slate-500 mt-1">Seret &amp; lepas gambar ke sini, atau klik untuk memilih dari perangkat Anda.</p>
                    <span class="inline-block mt-3 px-3 py-1 bg-white border border-blue-200 rounded-lg text-[10px] font-bold text-blue-600 group-hover:bg-blue-600 group-hover:text-white transition">Pilih File Gambar</span>
                </div>
            </div>

            <!-- Status 4: Uploading -->
            <div id="logoUploadingState" class="hidden p-6 text-center space-y-3 bg-white/80 rounded-2xl border border-blue-100">
                <div class="inline-block w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                <p class="text-xs font-bold text-slate-800">Mengunggah logo...</p>
                <p class="text-[10px] text-slate-500">Mohon tunggu sebentar.</p>
            </div>

            <div class="mt-5 pt-4 border-t border-blue-100/80 space-y-1 text-[11px] text-slate-500">
                <div class="flex items-center justify-between">
                    <span>Format: <strong class="text-slate-700">JPG / PNG</strong></span>
                    <span>Maksimal: <strong class="text-slate-700">2 MB</strong></span>
                </div>
                <p class="text-[10px] text-slate-500">Dimensi yang dianjurkan: <strong class="text-slate-700">64×64 px</strong> hingga <strong class="text-slate-700">4000×4000 px</strong></p>
            </div>
        </div>
    </div>

    <!-- 2. Kartu Indikator Kelengkapan Profil -->
    <div id="profileCompletenessCard" class="{{ $cardShellClass }}">
        <div class="h-1 w-full bg-gradient-to-r from-sky-500 via-blue-600 to-indigo-500"></div>
        <div class="{{ $cardHeaderClass }} flex flex-wrap sm:flex-nowrap items-start justify-between gap-2.5">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm shadow-blue-600/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Kelengkapan Profil</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Diperbarui otomatis berdasarkan data aktual Anda.</p>
                </div>
            </div>
            <span id="completenessStatus" class="shrink-0 text-[10px] font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">
                Memuat...
            </span>
        </div>

        <div class="p-4 sm:p-6">
            <div class="bg-white/90 rounded-2xl p-4 border border-blue-100/70 shadow-sm mb-4">
                <div class="flex items-baseline justify-between mb-2">
                    <div class="flex items-baseline gap-2">
                        <span id="completenessPercent" class="text-2xl font-extrabold text-slate-900">0%</span>
                        <span id="completenessFraction" class="text-xs text-slate-500">0 dari 8 dilengkapi</span>
                    </div>
                </div>

                <div id="completenessProgressbar" role="progressbar" aria-label="Persentase kelengkapan profil organisasi" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"
                    class="w-full h-2.5 bg-slate-200/80 rounded-full overflow-hidden">
                    <div id="completenessBar" class="h-full bg-blue-600 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>

            <p id="completenessMissingSummary" class="hidden mb-4 text-[11px] text-amber-800 bg-gradient-to-r from-amber-50 to-orange-50/70 border border-amber-200/80 rounded-xl px-3 py-2 leading-relaxed"></p>

            <ul id="completenessChecklist" class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs"></ul>
        </div>
    </div>

    <!-- 3. Kartu Pratinjau Profil Organisasi (Real-time) -->
    <div id="profilePreviewCard" class="{{ $cardShellClass }}">
        <div class="h-1 w-full bg-gradient-to-r from-indigo-500 via-blue-600 to-cyan-500"></div>
        <div class="{{ $cardHeaderClass }} flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-600 to-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm shadow-indigo-600/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-slate-900">Pratinjau Profil Organisasi</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Tampilan ringkas yang dilihat mahasiswa.</p>
                </div>
            </div>
            <span class="shrink-0 inline-flex items-center gap-1.5 text-[10px] font-semibold px-2.5 py-1 rounded-full bg-white text-blue-700 border border-blue-200 shadow-sm">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                Live
            </span>
        </div>

        <div class="p-4 sm:p-6">
            <div class="rounded-2xl bg-white/95 border border-blue-100/80 p-4 space-y-3.5 shadow-sm">
                <div class="flex items-start gap-3.5">
                    <!-- Logo Organisasi (atau Inisial Placeholder jika belum unggah logo) -->
                    <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100 flex items-center justify-center shrink-0 overflow-hidden shadow-sm">
                        <img id="previewLogoImg" src="" alt="Pratinjau logo organisasi" class="hidden w-full h-full object-contain p-1.5 bg-white">
                        <div id="previewLogoPlaceholder" class="w-full h-full bg-gradient-to-br from-blue-50 via-sky-50 to-indigo-100 text-blue-700 flex items-center justify-center font-extrabold text-sm tracking-wide">
                            <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3M9 9v.01M9 12v.01M9 15v.01M13 12v.01M13 15v.01" />
                            </svg>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <h3 id="previewNamaOrganisasi" class="text-sm font-bold text-slate-900 truncate max-w-full">
                                Nama organisasi belum diisi
                            </h3>
                            <span id="previewVerificationBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border bg-amber-50 text-amber-700 border-amber-200">
                                Menunggu Verifikasi
                            </span>
                        </div>
                        <p id="previewBidangUsaha" class="text-xs font-medium text-blue-600 mt-0.5 truncate">
                            Bidang usaha belum diisi
                        </p>
                        <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-600 min-w-0">
                            <svg id="previewLokasiIcon" class="w-3.5 h-3.5 text-slate-500 shrink-0 transition-colors" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span id="previewLokasi" class="truncate italic text-slate-500">Lokasi belum diisi</span>
                        </div>
                    </div>
                </div>

                <div id="previewEmptyInfoNotice" class="hidden rounded-xl bg-blue-50/75 border border-blue-100 px-3 py-2 text-[11px] text-blue-800 leading-relaxed">
                    Belum ada informasi lengkap profil organisasi. Lengkapi detail di formulir agar mahasiswa dapat mengenal organisasi Anda.
                </div>

                <p id="previewVerificationNote" class="hidden text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2 leading-relaxed"></p>

                <div class="border-t border-blue-100/70 pt-3 space-y-1.5">
                    <p id="previewDeskripsi" class="text-xs text-slate-600 leading-relaxed whitespace-pre-line break-words line-clamp-3">
                        Belum ada deskripsi organisasi.
                    </p>
                    <button type="button" id="btnTogglePreviewDeskripsi" aria-expanded="false"
                        class="hidden text-[11px] font-bold text-blue-700 hover:text-blue-800 hover:underline rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        Baca selengkapnya
                    </button>
                </div>

                <!-- Kelompok Kontak & Tautan Organisasi (PBI-07) -->
                <div class="pt-3 border-t border-blue-100/70 space-y-2 text-xs">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Kontak &amp; Tautan</p>

                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span id="previewKontak" class="truncate italic text-slate-500">Kontak belum diisi</span>
                        </div>
                        <button type="button" id="btnCopyKontak" aria-label="Salin nomor kontak organisasi"
                            class="hidden shrink-0 px-2 py-0.5 rounded-md bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-[10px] font-bold border border-slate-200 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                            Salin
                        </button>
                    </div>

                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span id="previewEmail" class="truncate text-slate-600">-</span>
                        </div>
                        <button type="button" id="btnCopyEmail" aria-label="Salin alamat email organisasi"
                            class="hidden shrink-0 px-2 py-0.5 rounded-md bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-[10px] font-bold border border-slate-200 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                            Salin
                        </button>
                    </div>

                    <div id="previewWebsiteWrapper" class="flex items-center gap-1.5 min-w-0">
                        <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                        </svg>
                        <a id="previewWebsiteLink" href="#" target="_blank" rel="noopener noreferrer"
                           class="hidden text-blue-600 hover:underline font-medium truncate"></a>
                        <span id="previewWebsiteText" class="hidden text-slate-600 font-medium truncate"></span>
                        <span id="previewWebsiteEmpty" class="italic text-slate-500 truncate">Website belum diisi</span>
                    </div>
                </div>

                <div class="pt-2.5 border-t border-blue-100/70 flex flex-wrap items-center justify-between gap-2">
                    <p id="previewLastUpdated" class="hidden text-[10px] text-slate-500"></p>
                    <button type="button" id="btnFocusEditForm"
                        class="ml-auto inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        Edit Profil &rarr;
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Kartu Tips Profil Organisasi -->
    <div class="bg-gradient-to-br from-blue-50/90 via-sky-50/60 to-indigo-50/80 border border-blue-100 rounded-3xl p-5 text-xs text-blue-900 shadow-sm">
        <p class="font-bold mb-1.5 text-blue-800">Tips Profil Organisasi</p>
        <ul class="list-disc list-inside space-y-1 text-[11px] text-blue-800/90">
            <li>Gunakan logo berlatar bersih dengan resolusi yang cukup jelas.</li>
            <li>Lengkapi deskripsi agar mahasiswa memahami budaya kerja Anda.</li>
            <li>Pastikan kontak dan website aktif agar mudah dihubungi kandidat.</li>
        </ul>
    </div>
</div>
