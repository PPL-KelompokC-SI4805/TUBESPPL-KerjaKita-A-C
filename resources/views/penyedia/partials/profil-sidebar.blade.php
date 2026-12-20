<!-- PANEL KANAN: Kelola Logo, Kelengkapan Profil, Pratinjau & Tips -->
<div class="lg:col-span-5 space-y-6">

    <!-- 1. Kartu Kelola Logo -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
        <div class="pb-4 border-b border-slate-100 mb-5">
            <h2 class="text-base font-bold text-slate-900">Kelola Logo</h2>
            <p class="text-[11px] text-slate-500 mt-0.5">Tampil pada profil dan lowongan Anda.</p>
        </div>

        <!-- Input File Tersembunyi -->
        <input type="file" id="logoFileInput" accept="image/png,image/jpeg" class="hidden">

        <!-- Status 1: Preview Logo Sebelum Disimpan (Draft) -->
        <div id="logoDraftState" class="hidden space-y-4">
            <div class="p-4 rounded-2xl bg-blue-50/60 border border-blue-200 flex flex-col items-center justify-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700">
                    Pratinjau Sebelum Disimpan
                </span>
                <img id="logoDraftPreview" src="" alt="Pratinjau logo sebelum disimpan" class="max-h-36 max-w-full rounded-xl object-contain bg-white p-1.5 border border-slate-200">
                <p id="logoDraftMeta" class="text-[11px] text-slate-600 font-medium text-center truncate max-w-full"></p>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <button type="button" id="btnCancelLogoDraft"
                    class="w-full py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition text-center">
                    Batal
                </button>
                <button type="button" id="btnSaveLogoDraft"
                    class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm">
                    <span id="uploadLogoSpinner" class="spinner hidden"></span>
                    <span id="uploadLogoBtnText">Simpan Logo</span>
                </button>
            </div>
        </div>

        <!-- Status 2: Logo Tersimpan & Aktif -->
        <div id="logoActiveState" class="hidden space-y-4">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center">
                <img id="logoPreview" src="" alt="Logo organisasi" class="max-h-36 max-w-full rounded-xl object-contain">
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <button type="button" id="btnTriggerChangeLogo"
                    class="w-full py-2.5 px-4 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs rounded-xl transition text-center border border-blue-200">
                    Ganti Logo
                </button>

                <button type="button" id="btnOpenDeleteLogo"
                    class="w-full py-2.5 px-4 text-red-600 hover:bg-red-50 font-bold text-xs rounded-xl transition text-center border border-red-100">
                    Hapus Logo
                </button>
            </div>
        </div>

        <!-- Status 3: Belum Ada Logo (Dropzone) -->
        <div id="logoEmptyState" class="space-y-4">
            <div id="logoDropzone" role="button" tabindex="0"
                class="border-2 border-dashed border-slate-200 hover:border-blue-400 bg-slate-50 hover:bg-blue-50/50 rounded-2xl p-6 text-center cursor-pointer transition group">
                <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-blue-600 flex items-center justify-center mx-auto mb-3 shadow-sm group-hover:border-blue-200 group-hover:bg-blue-50 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-800">Unggah Logo Organisasi</p>
                <p class="text-[11px] text-slate-500 mt-1">Klik di sini untuk memilih gambar dari perangkat Anda.</p>
                <span class="inline-block mt-3 px-3 py-1 bg-white border border-slate-200 rounded-lg text-[10px] font-bold text-blue-600 group-hover:border-blue-200 transition">Pilih File Gambar</span>
            </div>
        </div>

        <!-- Status 4: Uploading -->
        <div id="logoUploadingState" class="hidden p-6 text-center space-y-3">
            <div class="inline-block w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
            <p class="text-xs font-bold text-slate-800">Mengunggah logo...</p>
            <p class="text-[10px] text-slate-500">Mohon tunggu sebentar.</p>
        </div>

        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
            <span>Format: <strong>JPG / PNG</strong></span>
            <span>Maksimal: <strong>2 MB</strong></span>
        </div>
    </div>

    <!-- 2. Kartu Indikator Kelengkapan Profil -->
    <div id="profileCompletenessCard" class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
        <div class="flex items-start justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Kelengkapan Profil</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Diperbarui otomatis berdasarkan data aktual Anda.</p>
            </div>
            <span id="completenessStatus" class="shrink-0 text-[10px] font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">
                Memuat...
            </span>
        </div>

        <div class="flex items-baseline justify-between mb-2">
            <div class="flex items-baseline gap-2">
                <span id="completenessPercent" class="text-2xl font-extrabold text-slate-900">0%</span>
                <span id="completenessFraction" class="text-xs text-slate-500">0 dari 8 dilengkapi</span>
            </div>
        </div>

        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-4">
            <div id="completenessBar" class="h-full bg-blue-600 rounded-full transition-all duration-300" style="width: 0%"></div>
        </div>

        <p id="completenessMissingSummary" class="hidden mb-4 text-[11px] text-amber-800 bg-amber-50 border border-amber-100 rounded-xl px-3 py-2 leading-relaxed"></p>

        <ul id="completenessChecklist" class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs"></ul>
    </div>

    <!-- 3. Kartu Pratinjau Profil Organisasi (Real-time) -->
    <div id="profilePreviewCard" class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Pratinjau Profil Organisasi</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Tampilan ringkas yang dilihat mahasiswa.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-100">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                Live
            </span>
        </div>

        <div class="rounded-2xl bg-slate-50/80 border border-slate-200/80 p-4 space-y-3.5">
            <div class="flex items-start gap-3.5">
                <!-- Logo / Placeholder -->
                <div class="w-14 h-14 rounded-2xl bg-white border border-slate-200 flex items-center justify-center shrink-0 overflow-hidden shadow-sm">
                    <img id="previewLogoImg" src="" alt="Pratinjau logo organisasi" class="hidden w-full h-full object-contain p-1.5">
                    <div id="previewLogoPlaceholder" class="w-full h-full bg-gradient-to-br from-blue-50 to-slate-100 text-blue-700 flex items-center justify-center font-extrabold text-sm tracking-wide">
                        <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3M9 9v.01M9 12v.01M9 15v.01M13 12v.01M13 15v.01" />
                        </svg>
                    </div>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 id="previewNamaOrganisasi" class="text-sm font-bold text-slate-900 truncate">
                        Nama organisasi belum diisi
                    </h3>
                    <p id="previewBidangUsaha" class="text-xs font-medium text-blue-600 mt-0.5 truncate">
                        Bidang usaha belum diisi
                    </p>
                    <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                        <svg id="previewLokasiIcon" class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-colors" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span id="previewLokasi" class="truncate italic text-slate-400">Lokasi belum diisi</span>
                    </div>
                </div>
            </div>

            <p id="previewDeskripsi" class="text-xs text-slate-600 leading-relaxed line-clamp-3 border-t border-slate-200/70 pt-3">
                Belum ada deskripsi organisasi.
            </p>

            <div id="previewWebsiteWrapper" class="hidden pt-2 border-t border-slate-200/70 flex items-center gap-1.5 text-xs">
                <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
                <a id="previewWebsiteLink" href="#" target="_blank" rel="noopener noreferrer"
                   class="text-blue-600 hover:underline font-medium truncate"></a>
                <span id="previewWebsiteText" class="hidden text-slate-600 font-medium truncate"></span>
            </div>
        </div>
    </div>

    <!-- 4. Kartu Tips Profil Organisasi -->
    <div class="bg-blue-50/70 border border-blue-100 rounded-3xl p-5 text-xs text-blue-900">
        <p class="font-bold mb-1.5 text-blue-800">Tips Profil Organisasi</p>
        <ul class="list-disc list-inside space-y-1 text-[11px] text-blue-800/90">
            <li>Gunakan logo berlatar bersih dengan resolusi yang cukup jelas.</li>
            <li>Lengkapi deskripsi agar mahasiswa memahami budaya kerja Anda.</li>
            <li>Pastikan kontak dan website aktif agar mudah dihubungi kandidat.</li>
        </ul>
    </div>
</div>
