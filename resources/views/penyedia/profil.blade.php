<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Profil Organisasi & Kelola Logo - KerjaKita</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }
        .spinner {
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-radius: 50%;
            border-top-color: #ffffff;
            width: 1rem;
            height: 1rem;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col font-sans text-slate-800">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-blue-600 focus:text-white focus:text-xs focus:font-bold focus:shadow-lg">
        Langsung ke konten utama
    </a>

    <!-- Inject Bearer Token dari Controller Blade -->
    <script>
        window.AUTH_TOKEN = "{{ $apiToken ?? '' }}";
        if (window.AUTH_TOKEN) {
            localStorage.setItem('auth_token', window.AUTH_TOKEN);
        }
    </script>

    <!-- Top Navigation Bar -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center gap-3">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <a href="{{ route('dashboard') }}" data-guard-nav
                       class="flex items-center justify-center shrink-0 group rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        <img
                            src="{{ asset('images/kerjakita-icon.png') }}"
                            alt="Logo KerjaKita"
                            class="w-10 h-10 object-contain group-hover:scale-105 transition"
                        >
                    </a>

                    <span class="text-slate-300" aria-hidden="true">|</span>

                    <a href="{{ route('dashboard') }}" data-guard-nav
                       class="text-xs font-semibold text-slate-600 hover:text-blue-700 transition flex items-center gap-1 truncate rounded-lg px-1.5 py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        &larr; Kembali ke Dashboard
                    </a>
                </div>

                <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                    <div class="hidden sm:block text-right max-w-[180px] md:max-w-[260px]">
                        <p class="text-xs font-bold text-slate-800 truncate" id="navUserName">{{ Auth::user()->penyediaProfile?->nama_organisasi ?: Auth::user()->name }}</p>
                        <p class="text-[10px] font-semibold text-blue-700 uppercase tracking-wider">Penyedia</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 bg-slate-100 hover:bg-red-50 hover:text-red-700 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <main id="main-content" class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 flex-1">

        <!-- Page Header & Alert -->
        <div class="mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Profil Organisasi & Kelola Logo</h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Kelola informasi organisasi dan logo agar mahasiswa dapat mengenali Anda saat melihat lowongan.</p>
                </div>

                <span id="unsavedBadge" role="status" aria-live="polite" class="hidden self-start sm:self-auto inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-300">
                    <span class="w-2 h-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                    Perubahan belum disimpan
                </span>
            </div>

            <!-- Banner Status Verifikasi Profil (Data Aktual dari Database) -->
            <div id="verificationStatusBanner" role="status" aria-live="polite"
                class="hidden mt-4 p-4 rounded-2xl border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 shadow-sm">
                <div class="flex items-start sm:items-center gap-3 min-w-0">
                    <span id="verificationStatusBadge" class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border">
                        Menunggu Verifikasi
                    </span>
                    <p id="verificationStatusDescription" class="text-xs leading-relaxed"></p>
                </div>
            </div>

            <div id="alertContainer" role="alert" aria-live="polite"
                class="hidden mt-4 p-4 rounded-2xl text-xs sm:text-sm font-medium border flex items-start justify-between gap-3 shadow-sm transition">
                <div class="flex items-start gap-2.5 min-w-0">
                    <span id="alertIcon" class="shrink-0 mt-0.5" aria-hidden="true"></span>
                    <div class="min-w-0 break-words leading-relaxed" id="alertMessage"></div>
                </div>
                <button type="button" id="btnCloseAlert" aria-label="Tutup notifikasi"
                    class="text-slate-600 hover:text-slate-900 text-base leading-none shrink-0 rounded-lg px-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">&times;</button>
            </div>
        </div>

        <!-- Skeleton Loading -->
        <div id="loadingSkeleton" class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 animate-pulse">
            <div class="lg:col-span-7 bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 h-[34rem]"></div>
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white p-6 rounded-3xl border border-slate-200 h-56"></div>
                <div class="bg-white p-6 rounded-3xl border border-slate-200 h-52"></div>
                <div class="bg-white p-6 rounded-3xl border border-slate-200 h-44"></div>
            </div>
        </div>

        <!-- Error State Saat Gagal Memuat Profil -->
        <div id="profileErrorState" class="hidden bg-white rounded-3xl border border-rose-200 p-8 sm:p-10 text-center shadow-sm max-w-xl mx-auto my-6">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center mx-auto mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1.5 1.5 0 004.09 19h15.82a1.5 1.5 0 001.3-2.14l-7.5-13a1.5 1.5 0 00-2.6 0z" />
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-900 mb-1">Gagal Memuat Data Profil Organisasi</h2>
            <p id="profileErrorMessage" class="text-xs text-slate-500 leading-relaxed mb-5">
                Terjadi kendala saat mengambil data profil dari server. Silakan periksa koneksi Anda lalu coba muat ulang.
            </p>
            <button type="button" id="btnRetryFetchProfile"
                class="px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                Coba Muat Ulang
            </button>
        </div>

        <!-- Konten Utama -->
        <div id="profileContent" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            <!-- PANEL KIRI: Informasi Organisasi -->
            <div class="lg:col-span-7 overflow-hidden bg-gradient-to-br from-white via-blue-50/40 to-indigo-50/50 rounded-3xl border border-blue-100/90 shadow-md shadow-blue-900/5 min-w-0">
                <div class="h-1.5 w-full bg-gradient-to-r from-blue-600 via-sky-500 to-indigo-500"></div>

                <div class="px-5 sm:px-8 pt-6 pb-5 bg-gradient-to-r from-blue-50/80 via-sky-50/40 to-indigo-50/60 border-b border-blue-100/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm shadow-blue-600/20">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3M9 9v.01M9 12v.01M9 15v.01M13 12v.01M13 15v.01" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Informasi Organisasi</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Perbarui data organisasi Anda secara berkala. Kolom bertanda <span class="text-red-600 font-bold">*</span> wajib diisi.</p>
                        </div>
                    </div>
                    <p id="profileLastUpdated" class="hidden shrink-0 max-w-full break-words text-[11px] font-medium text-slate-600 bg-white/80 border border-blue-100 px-3 py-1 rounded-full self-start sm:self-center"></p>
                </div>

                <!-- Empty State Banner untuk Profil yang Baru / Belum Diisi -->
                <div id="profileEmptyBanner" class="hidden mx-5 sm:mx-8 mt-5 p-4 rounded-2xl bg-gradient-to-r from-blue-50 via-sky-50/80 to-indigo-50 border border-blue-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-white text-blue-600 border border-blue-100 flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-blue-900">Profil Organisasi Anda Masih Kosong</p>
                            <p class="text-[11px] text-blue-800/85 mt-0.5 leading-relaxed">
                                Lengkapi bidang usaha, lokasi, deskripsi, dan logo organisasi Anda agar mahasiswa dapat mengenali mitra Anda secara profesional pada setiap lowongan.
                            </p>
                        </div>
                    </div>
                    <button type="button" id="btnEmptyStartEdit"
                        class="shrink-0 self-start sm:self-center px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold rounded-xl transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        Mulai Lengkapi
                    </button>
                </div>

                @php
                    $inputClass = 'w-full px-3.5 py-2.5 text-xs sm:text-sm bg-gradient-to-b from-slate-50/80 to-white border border-slate-300 hover:border-blue-300 focus:bg-white rounded-xl focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 outline-none transition';
                    $sectionCardClass = 'bg-white/90 rounded-2xl p-4 sm:p-5 border border-blue-100/70 shadow-sm';
                @endphp

                <form id="profileForm" class="p-5 sm:p-8 space-y-5" novalidate>

                    <!-- Bagian 1: Identitas -->
                    <div class="{{ $sectionCardClass }}">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-blue-700 mb-3.5">1. Identitas Organisasi</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 mb-1">
                                    <label for="nama_organisasi" class="block text-xs font-bold text-slate-800">
                                        Nama Organisasi <span class="text-red-600" aria-hidden="true">*</span>
                                    </label>
                                    <span class="text-[11px] text-slate-600 tabular-nums" id="namaOrganisasiCounter" aria-live="polite">0 / 255 karakter</span>
                                </div>
                                <input type="text" id="nama_organisasi" name="nama_organisasi" required aria-required="true" aria-describedby="namaOrganisasiCounter err_nama_organisasi"
                                    class="{{ $inputClass }}"
                                    placeholder="Contoh: PT Teknologi Nusantara">
                                <p class="text-[11px] text-red-600 font-medium mt-1 hidden" id="err_nama_organisasi" role="alert"></p>
                            </div>

                            <div>
                                <label for="user_email" class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-bold text-slate-800 mb-1">
                                    <span>Alamat Email</span>
                                    <span class="text-[10px] text-slate-500 font-normal">Dari Akun (Tidak dapat diubah)</span>
                                </label>
                                <input type="email" id="user_email" readonly aria-readonly="true"
                                    class="w-full px-3.5 py-2.5 text-xs sm:text-sm bg-slate-100/80 border border-slate-200 rounded-xl text-slate-600 cursor-not-allowed outline-none">
                            </div>

                            <div>
                                <label for="bidang_usaha" class="block text-xs font-bold text-slate-800 mb-1">Bidang Usaha</label>
                                <input type="text" id="bidang_usaha" name="bidang_usaha" aria-describedby="err_bidang_usaha" maxlength="255"
                                    class="{{ $inputClass }}"
                                    placeholder="Contoh: Teknologi Informasi">
                                <p class="text-[11px] text-red-600 font-medium mt-1 hidden" id="err_bidang_usaha" role="alert"></p>
                            </div>

                            <div>
                                <label for="kontak" class="block text-xs font-bold text-slate-800 mb-1">Kontak (Telepon / WhatsApp)</label>
                                <input type="tel" id="kontak" name="kontak" aria-describedby="hint_kontak err_kontak" maxlength="100"
                                    class="{{ $inputClass }}"
                                    placeholder="Contoh: 081234567890">
                                <p class="text-[10px] text-slate-500 mt-1" id="hint_kontak">Gunakan 8–20 karakter angka (contoh: 081234567890 atau +62 812-3456-7890).</p>
                                <p class="text-[11px] text-red-600 font-medium mt-1 hidden" id="err_kontak" role="alert"></p>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="website" class="block text-xs font-bold text-slate-800 mb-1">Website</label>
                                <input type="url" id="website" name="website" aria-describedby="hint_website err_website" maxlength="255"
                                    class="{{ $inputClass }}"
                                    placeholder="https://perusahaan.com">
                                <p class="text-[10px] text-slate-500 mt-1" id="hint_website">Awali dengan https:// atau http:// (contoh: https://perusahaan.com).</p>
                                <p class="text-[11px] text-red-600 font-medium mt-1 hidden" id="err_website" role="alert"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Lokasi -->
                    <div class="{{ $sectionCardClass }}">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-blue-700 mb-3.5">2. Lokasi</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="kota" class="block text-xs font-bold text-slate-800 mb-1">Kota</label>
                                <input type="text" id="kota" name="kota" aria-describedby="err_kota" maxlength="100"
                                    class="{{ $inputClass }}"
                                    placeholder="Contoh: Bandung">
                                <p class="text-[11px] text-red-600 font-medium mt-1 hidden" id="err_kota" role="alert"></p>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="alamat" class="block text-xs font-bold text-slate-800 mb-1">Alamat Lengkap</label>
                                <textarea id="alamat" name="alamat" rows="2" aria-describedby="err_alamat" maxlength="1000"
                                    class="{{ $inputClass }}"
                                    placeholder="Jalan, nomor, kecamatan, kode pos..."></textarea>
                                <p class="text-[11px] text-red-600 font-medium mt-1 hidden" id="err_alamat" role="alert"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 3: Deskripsi -->
                    <div class="{{ $sectionCardClass }}">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-blue-700 mb-3.5">3. Deskripsi Organisasi</h3>
                        <div class="flex justify-between items-center gap-2 mb-1">
                            <label for="deskripsi" class="block text-xs font-bold text-slate-800">Tentang Organisasi</label>
                            <span class="text-[11px] text-slate-600 tabular-nums" id="deskripsiCounter" aria-live="polite">0 / 2000 karakter</span>
                        </div>
                        <textarea id="deskripsi" name="deskripsi" rows="4" aria-describedby="deskripsiCounter err_deskripsi"
                            class="{{ $inputClass }}"
                            placeholder="Ceritakan profil singkat, visi, dan budaya kerja organisasi Anda..."></textarea>
                        <p class="text-[11px] text-red-600 font-medium mt-1 hidden" id="err_deskripsi" role="alert"></p>
                    </div>

                    <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-blue-100/80">
                        <button type="button" id="btnResetChanges"
                            class="hidden px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs rounded-xl border border-slate-300 transition text-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                            Batalkan Perubahan
                        </button>

                        <button type="submit" id="btnSaveProfile"
                            class="sm:ml-auto w-full sm:w-auto px-6 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs sm:text-sm rounded-xl transition shadow-md shadow-blue-600/20 hover:shadow-lg flex items-center justify-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                            <span id="saveSpinner" class="spinner hidden" aria-hidden="true"></span>
                            <span id="saveBtnText">Simpan Perubahan Profil</span>
                        </button>
                    </div>
                </form>
            </div>

            @include('penyedia.partials.profil-sidebar')
        </div>
    </main>

    @include('penyedia.partials.profil-modals')

    <!-- LOGIKA JAVASCRIPT & INTEGRASI API AXIOS (F-07, F-08, F-09) -->
    <script>
        (() => {
            const API_PROFILE = '/api/penyedia/profile';
            const API_LOGO = '/api/penyedia/profile/logo';
            const MAX_LOGO_BYTES = 2 * 1024 * 1024;
            const MIN_LOGO_DIM = 64;
            const MAX_LOGO_DIM = 4000;
            const MAX_NAMA_LEN = 255;
            const MAX_DESKRIPSI_LEN = 2000;
            const ALLOWED_LOGO_TYPES = ['image/jpeg', 'image/png'];
            const PROFILE_FIELD_LABELS = {
                nama_organisasi: 'Nama Organisasi',
                bidang_usaha: 'Bidang Usaha',
                kontak: 'Kontak',
                website: 'Website',
                kota: 'Kota',
                alamat: 'Alamat Lengkap',
                deskripsi: 'Deskripsi Organisasi'
            };
            const PROFILE_INPUT_IDS = Object.keys(PROFILE_FIELD_LABELS);

            const state = {
                profile: null,
                savedForm: null,
                savedLogoUrl: '',
                pendingLogoFile: null,
                pendingLogoObjectUrl: '',
                pendingLogoDims: null,
                pendingCroppedFile: null,
                pendingCroppedObjectUrl: '',
                pendingCroppedDims: null,
                cropSquareEnabled: false,
                pendingSavePayload: null,
                pendingNavigationUrl: null,
                isPreviewDescExpanded: false,
                isSavingProfile: false,
                isUploadingLogo: false,
                isDeletingLogo: false,
                bypassUnloadGuard: false,
                lastFocusedElement: null
            };

            const byId = id => document.getElementById(id);

            function getApiClient() {
                const token = window.AUTH_TOKEN || localStorage.getItem('auth_token') || '';
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                return axios.create({
                    headers: {
                        'Authorization': token ? `Bearer ${token}` : '',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
            }

            // ── Snapshot, Normalisasi & Dirty Tracking ────────────────
            function normalizeFieldValue(fieldId, rawValue) {
                const str = String(rawValue || '');
                if (fieldId === 'alamat' || fieldId === 'deskripsi') {
                    return str.trim().replace(/[ \t]+/g, ' ').replace(/\n{3,}/g, '\n\n');
                }
                return str.trim().replace(/\s+/g, ' ');
            }

            function getFormValues() {
                return PROFILE_INPUT_IDS.reduce((acc, id) => {
                    acc[id] = normalizeFieldValue(id, byId(id)?.value || '');
                    return acc;
                }, {});
            }

            function getActiveDraftLogo() {
                if (state.cropSquareEnabled && state.pendingCroppedFile && state.pendingCroppedObjectUrl) {
                    return {
                        file: state.pendingCroppedFile,
                        url: state.pendingCroppedObjectUrl,
                        dims: state.pendingCroppedDims,
                        cropped: true
                    };
                }
                if (state.pendingLogoFile && state.pendingLogoObjectUrl) {
                    return {
                        file: state.pendingLogoFile,
                        url: state.pendingLogoObjectUrl,
                        dims: state.pendingLogoDims,
                        cropped: false
                    };
                }
                return null;
            }

            function getSnapshot() {
                const values = getFormValues();
                const hasSavedLogo = Boolean(state.profile && state.profile.logo_url);
                const draftLogo = getActiveDraftLogo();

                return {
                    ...values,
                    hasLogo: Boolean(draftLogo) || hasSavedLogo,
                    logoUrl: draftLogo ? draftLogo.url : state.savedLogoUrl
                };
            }

            function hasUnsavedChanges() {
                if (state.pendingLogoFile) return true;
                if (!state.savedForm) return false;

                const current = getFormValues();
                return PROFILE_INPUT_IDS.some(id => current[id] !== state.savedForm[id]);
            }

            function updateUnsavedIndicators() {
                const dirty = hasUnsavedChanges();
                byId('unsavedBadge').classList.toggle('hidden', !dirty);
                byId('btnResetChanges').classList.toggle('hidden', !dirty);
            }

            // ── Notifikasi & Validasi UI ──────────────────────────────
            function showAlert(message, type = 'success') {
                const container = byId('alertContainer');
                const iconEl = byId('alertIcon');
                const msgEl = byId('alertMessage');

                container.classList.remove(
                    'hidden',
                    'bg-emerald-50', 'border-emerald-200', 'text-emerald-800',
                    'bg-red-50', 'border-red-200', 'text-red-800',
                    'bg-amber-50', 'border-amber-200', 'text-amber-800'
                );

                if (type === 'success') {
                    container.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
                    if (iconEl) {
                        iconEl.innerHTML = '<svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>';
                    }
                } else if (type === 'warning') {
                    container.classList.add('bg-amber-50', 'border-amber-200', 'text-amber-800');
                    if (iconEl) {
                        iconEl.innerHTML = '<svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1.5 1.5 0 004.09 19h15.82a1.5 1.5 0 001.3-2.14l-7.5-13a1.5 1.5 0 00-2.6 0z" /></svg>';
                    }
                } else {
                    container.classList.add('bg-red-50', 'border-red-200', 'text-red-800');
                    if (iconEl) {
                        iconEl.innerHTML = '<svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>';
                    }
                }

                msgEl.textContent = message;
                container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            function closeAlert() {
                byId('alertContainer').classList.add('hidden');
            }

            function setFieldError(fieldId, message) {
                const errEl = byId(`err_${fieldId}`);
                const inputEl = byId(fieldId);

                if (errEl) {
                    errEl.textContent = message || '';
                    errEl.classList.toggle('hidden', !message);
                }
                if (inputEl) {
                    inputEl.classList.toggle('border-red-400', Boolean(message));
                    inputEl.classList.toggle('border-slate-300', !message);
                    inputEl.setAttribute('aria-invalid', message ? 'true' : 'false');
                }
            }

            function clearValidationErrors() {
                PROFILE_INPUT_IDS.forEach(id => setFieldError(id, ''));
            }

            function displayValidationErrors(errors) {
                Object.entries(errors || {}).forEach(([key, messages]) => {
                    const msg = Array.isArray(messages) ? messages[0] : messages;
                    setFieldError(key, msg);
                });
            }

            function isValidHttpUrl(value) {
                try {
                    const parsed = new URL(value);
                    return parsed.protocol === 'http:' || parsed.protocol === 'https:';
                } catch {
                    return false;
                }
            }

            function isValidPhoneContact(value) {
                return /^[0-9+\-\s()]{8,20}$/.test(value);
            }

            function validateProfileForm(values) {
                const errors = {};

                if (!values.nama_organisasi) {
                    errors.nama_organisasi = 'Nama organisasi wajib diisi dan tidak boleh hanya berisi spasi.';
                } else if (values.nama_organisasi.length > MAX_NAMA_LEN) {
                    errors.nama_organisasi = `Nama organisasi maksimal ${MAX_NAMA_LEN} karakter.`;
                }

                if (values.bidang_usaha.length > 255) {
                    errors.bidang_usaha = 'Bidang usaha maksimal 255 karakter.';
                }

                if (values.kontak && !isValidPhoneContact(values.kontak)) {
                    errors.kontak = 'Format kontak tidak valid. Gunakan 8–20 karakter angka (contoh: 081234567890 atau +62 812-3456-7890).';
                } else if (values.kontak.length > 100) {
                    errors.kontak = 'Kontak maksimal 100 karakter.';
                }

                if (values.website && !isValidHttpUrl(values.website)) {
                    errors.website = 'Website harus berupa URL yang valid (contoh: https://perusahaan.com).';
                } else if (values.website.length > 255) {
                    errors.website = 'Website maksimal 255 karakter.';
                }

                if (values.kota.length > 100) {
                    errors.kota = 'Kota maksimal 100 karakter.';
                }

                if (values.alamat.length > 1000) {
                    errors.alamat = 'Alamat maksimal 1000 karakter.';
                }

                if (values.deskripsi.length > MAX_DESKRIPSI_LEN) {
                    errors.deskripsi = `Deskripsi maksimal ${MAX_DESKRIPSI_LEN} karakter.`;
                }

                return errors;
            }

            // ── Render: Counter, Kelengkapan & Live Preview ───────────
            function updateFieldCounter(fieldId, counterId, maxLen, warnAt) {
                const len = (byId(fieldId)?.value || '').length;
                const counter = byId(counterId);
                if (!counter) return len;

                counter.textContent = `${len} / ${maxLen} karakter`;
                counter.classList.remove('text-slate-600', 'text-amber-700', 'text-red-600', 'font-semibold');

                if (len > maxLen) {
                    counter.classList.add('text-red-600', 'font-semibold');
                } else if (len >= warnAt) {
                    counter.classList.add('text-amber-700', 'font-semibold');
                } else {
                    counter.classList.add('text-slate-600');
                }

                return len;
            }

            function updateCharacterCounters() {
                updateFieldCounter('nama_organisasi', 'namaOrganisasiCounter', MAX_NAMA_LEN, 220);
                updateFieldCounter('deskripsi', 'deskripsiCounter', MAX_DESKRIPSI_LEN, 1800);
            }

            function renderProfileCompleteness(snapshot) {
                const checklistItems = [
                    { label: 'Nama Organisasi', filled: Boolean(snapshot.nama_organisasi) },
                    { label: 'Bidang Usaha', filled: Boolean(snapshot.bidang_usaha) },
                    { label: 'Kontak', filled: Boolean(snapshot.kontak) },
                    { label: 'Website', filled: Boolean(snapshot.website) },
                    { label: 'Kota', filled: Boolean(snapshot.kota) },
                    { label: 'Alamat Lengkap', filled: Boolean(snapshot.alamat) },
                    { label: 'Deskripsi', filled: Boolean(snapshot.deskripsi) },
                    { label: 'Logo Organisasi', filled: snapshot.hasLogo }
                ];

                const total = checklistItems.length;
                const filledCount = checklistItems.filter(item => item.filled).length;
                const missingLabels = checklistItems.filter(item => !item.filled).map(item => item.label);
                const percent = Math.round((filledCount / total) * 100);
                const optionalFilled = checklistItems.slice(1).filter(item => item.filled).length;

                byId('profileEmptyBanner').classList.toggle('hidden', optionalFilled > 0);
                byId('previewEmptyInfoNotice')?.classList.toggle('hidden', optionalFilled > 0);
                byId('completenessPercent').textContent = `${percent}%`;
                byId('completenessFraction').textContent = `${filledCount} dari ${total} dilengkapi`;

                const bar = byId('completenessBar');
                bar.style.width = `${percent}%`;
                bar.classList.remove('bg-blue-600', 'bg-emerald-500');
                bar.classList.add(percent === 100 ? 'bg-emerald-500' : 'bg-blue-600');
                byId('completenessProgressbar')?.setAttribute('aria-valuenow', String(percent));

                const statusBadge = byId('completenessStatus');
                statusBadge.classList.remove(
                    'bg-slate-100', 'text-slate-600',
                    'bg-amber-50', 'text-amber-700',
                    'bg-blue-50', 'text-blue-700',
                    'bg-emerald-50', 'text-emerald-700'
                );

                if (percent === 100) {
                    statusBadge.textContent = 'Profil Lengkap';
                    statusBadge.classList.add('bg-emerald-50', 'text-emerald-700');
                } else if (percent >= 75) {
                    statusBadge.textContent = 'Hampir Lengkap';
                    statusBadge.classList.add('bg-blue-50', 'text-blue-700');
                } else {
                    statusBadge.textContent = 'Perlu Dilengkapi';
                    statusBadge.classList.add('bg-amber-50', 'text-amber-700');
                }

                const missingEl = byId('completenessMissingSummary');
                if (missingLabels.length > 0) {
                    missingEl.textContent = `Belum dilengkapi: ${missingLabels.join(', ')}.`;
                    missingEl.classList.remove('hidden');
                } else {
                    missingEl.textContent = '';
                    missingEl.classList.add('hidden');
                }

                const listEl = byId('completenessChecklist');
                listEl.innerHTML = '';

                checklistItems.forEach(item => {
                    const li = document.createElement('li');
                    li.className = item.filled
                        ? 'flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-blue-50/60 text-slate-700 font-medium min-w-0'
                        : 'flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-slate-50 text-slate-600 min-w-0';

                    const icon = document.createElement('span');
                    icon.className = item.filled
                        ? 'w-4 h-4 rounded-full bg-blue-600 text-white flex items-center justify-center text-[10px] font-bold shrink-0'
                        : 'w-4 h-4 rounded-full border border-slate-300 bg-white flex items-center justify-center text-[10px] shrink-0';
                    icon.setAttribute('aria-hidden', 'true');
                    icon.textContent = item.filled ? '✓' : '';

                    const label = document.createElement('span');
                    label.className = 'truncate text-[11px]';
                    label.textContent = item.label;

                    const srStatus = document.createElement('span');
                    srStatus.className = 'sr-only';
                    srStatus.textContent = item.filled ? ' (sudah diisi)' : ' (belum diisi)';

                    li.append(icon, label, srStatus);
                    listEl.appendChild(li);
                });
            }

            function renderVerificationStatus() {
                const badgeEl = byId('previewVerificationBadge');
                const noteEl = byId('previewVerificationNote');
                const bannerEl = byId('verificationStatusBanner');
                const bannerBadgeEl = byId('verificationStatusBadge');
                const bannerDescEl = byId('verificationStatusDescription');

                const rawStatus = state.profile?.verifikasi?.status ?? state.profile?.status_verifikasi ?? 'unverified';
                const statusMap = {
                    verified: {
                        label: 'Terverifikasi',
                        description: 'Profil organisasi Anda telah diverifikasi sebagai mitra resmi KerjaKita.',
                        badge: ['bg-emerald-50', 'text-emerald-800', 'border-emerald-300'],
                        banner: ['bg-emerald-50/70', 'border-emerald-200', 'text-emerald-900']
                    },
                    pending: {
                        label: 'Menunggu Verifikasi',
                        description: 'Data profil organisasi Anda tercatat dan sedang menunggu proses verifikasi.',
                        badge: ['bg-amber-50', 'text-amber-800', 'border-amber-300'],
                        banner: ['bg-amber-50/70', 'border-amber-200', 'text-amber-900']
                    },
                    rejected: {
                        label: 'Perlu Perbaikan Verifikasi',
                        description: 'Verifikasi organisasi memerlukan pembaruan data sesuai catatan verifikasi.',
                        badge: ['bg-rose-50', 'text-rose-800', 'border-rose-300'],
                        banner: ['bg-rose-50/70', 'border-rose-200', 'text-rose-900']
                    },
                    unverified: {
                        label: 'Belum Diverifikasi',
                        description: 'Profil organisasi Anda belum melalui proses verifikasi. Lengkapi data profil terlebih dahulu.',
                        badge: ['bg-slate-100', 'text-slate-700', 'border-slate-300'],
                        banner: ['bg-slate-100/80', 'border-slate-200', 'text-slate-800']
                    }
                };

                const meta = statusMap[rawStatus] || statusMap.unverified;
                const label = state.profile?.verifikasi?.label || meta.label;
                const description = state.profile?.verifikasi?.description || meta.description;
                const catatan = state.profile?.verifikasi?.catatan ?? state.profile?.catatan_verifikasi ?? null;

                const allBadgeClasses = [
                    'bg-emerald-50', 'text-emerald-800', 'border-emerald-300',
                    'bg-amber-50', 'text-amber-800', 'border-amber-300',
                    'bg-rose-50', 'text-rose-800', 'border-rose-300',
                    'bg-slate-100', 'text-slate-700', 'border-slate-300',
                    'text-emerald-700', 'border-emerald-200', 'text-amber-700', 'border-amber-200', 'text-rose-700', 'border-rose-200'
                ];
                const allBannerClasses = [
                    'bg-emerald-50/70', 'border-emerald-200', 'text-emerald-900',
                    'bg-amber-50/70', 'border-amber-200', 'text-amber-900',
                    'bg-rose-50/70', 'border-rose-200', 'text-rose-900',
                    'bg-slate-100/80', 'border-slate-200', 'text-slate-800'
                ];

                [badgeEl, bannerBadgeEl].forEach(el => {
                    if (!el) return;
                    el.textContent = label;
                    el.classList.remove(...allBadgeClasses);
                    el.classList.add(...meta.badge);
                });

                if (bannerEl && bannerDescEl) {
                    bannerEl.classList.remove('hidden', ...allBannerClasses);
                    bannerEl.classList.add(...meta.banner);
                    bannerDescEl.textContent = catatan ? `${description} Catatan: ${catatan}` : description;
                }

                if (catatan) {
                    noteEl.textContent = `Catatan verifikasi: ${catatan}`;
                    noteEl.classList.remove('hidden');
                } else {
                    noteEl.textContent = '';
                    noteEl.classList.add('hidden');
                }
            }

            function getInitials(name) {
                const words = name.split(/\s+/).filter(Boolean);
                if (words.length === 0) return '';
                if (words.length === 1) return words[0].slice(0, 2).toUpperCase();
                return (words[0][0] + words[1][0]).toUpperCase();
            }

            function renderProfilePreview(snapshot) {
                const logoImg = byId('previewLogoImg');
                const logoPlaceholder = byId('previewLogoPlaceholder');

                if (snapshot.hasLogo && snapshot.logoUrl) {
                    logoImg.onerror = () => {
                        logoImg.classList.add('hidden');
                        logoPlaceholder.classList.remove('hidden');
                    };
                    logoImg.src = snapshot.logoUrl;
                    logoImg.alt = snapshot.nama_organisasi
                        ? `Logo ${snapshot.nama_organisasi}`
                        : 'Pratinjau logo organisasi';
                    logoImg.classList.remove('hidden');
                    logoPlaceholder.classList.add('hidden');
                } else {
                    logoImg.classList.add('hidden');
                    logoPlaceholder.classList.remove('hidden');

                    const initials = getInitials(snapshot.nama_organisasi);
                    if (initials) {
                        logoPlaceholder.textContent = initials;
                    } else {
                        logoPlaceholder.innerHTML = '<svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3M9 9v.01M9 12v.01M9 15v.01M13 12v.01M13 15v.01" /></svg>';
                    }
                }

                renderVerificationStatus();

                const namaEl = byId('previewNamaOrganisasi');
                namaEl.textContent = snapshot.nama_organisasi || 'Nama organisasi belum diisi';
                namaEl.classList.toggle('italic', !snapshot.nama_organisasi);
                namaEl.classList.toggle('text-slate-500', !snapshot.nama_organisasi);
                namaEl.classList.toggle('text-slate-900', Boolean(snapshot.nama_organisasi));

                const bidangEl = byId('previewBidangUsaha');
                bidangEl.textContent = snapshot.bidang_usaha || 'Bidang usaha belum diisi';
                bidangEl.classList.toggle('italic', !snapshot.bidang_usaha);
                bidangEl.classList.toggle('text-slate-500', !snapshot.bidang_usaha);
                bidangEl.classList.toggle('text-blue-600', Boolean(snapshot.bidang_usaha));

                const kotaValue = snapshot.kota;
                const lokasiEl = byId('previewLokasi');
                const lokasiIcon = byId('previewLokasiIcon');
                lokasiEl.textContent = kotaValue || 'Lokasi belum diisi';
                lokasiEl.classList.toggle('italic', !kotaValue);
                lokasiEl.classList.toggle('text-slate-500', !kotaValue);
                lokasiEl.classList.toggle('text-slate-700', Boolean(kotaValue));
                lokasiEl.classList.toggle('font-medium', Boolean(kotaValue));
                if (lokasiIcon) {
                    lokasiIcon.classList.toggle('text-slate-500', !kotaValue);
                    lokasiIcon.classList.toggle('text-blue-500', Boolean(kotaValue));
                }

                const deskripsiEl = byId('previewDeskripsi');
                const toggleDescBtn = byId('btnTogglePreviewDeskripsi');
                const hasDesc = Boolean(snapshot.deskripsi);
                const isLongDesc = hasDesc && (snapshot.deskripsi.length > 160 || snapshot.deskripsi.split('\n').length > 3);

                deskripsiEl.textContent = snapshot.deskripsi || 'Belum ada deskripsi organisasi. Ceritakan profil singkat, visi, dan budaya kerja Anda.';
                deskripsiEl.classList.toggle('italic', !hasDesc);
                deskripsiEl.classList.toggle('text-slate-500', !hasDesc);
                deskripsiEl.classList.toggle('text-slate-600', hasDesc);
                deskripsiEl.classList.toggle('line-clamp-3', isLongDesc && !state.isPreviewDescExpanded);

                if (isLongDesc) {
                    toggleDescBtn.classList.remove('hidden');
                    toggleDescBtn.textContent = state.isPreviewDescExpanded ? 'Tampilkan ringkas' : 'Baca selengkapnya';
                    toggleDescBtn.setAttribute('aria-expanded', state.isPreviewDescExpanded ? 'true' : 'false');
                } else {
                    state.isPreviewDescExpanded = false;
                    toggleDescBtn.classList.add('hidden');
                }

                renderLastUpdated();

                const kontakEl = byId('previewKontak');
                const btnCopyKontak = byId('btnCopyKontak');
                if (kontakEl) {
                    kontakEl.textContent = snapshot.kontak || 'Kontak belum diisi';
                    kontakEl.classList.toggle('italic', !snapshot.kontak);
                    kontakEl.classList.toggle('text-slate-500', !snapshot.kontak);
                    kontakEl.classList.toggle('text-slate-700', Boolean(snapshot.kontak));
                    kontakEl.classList.toggle('font-medium', Boolean(snapshot.kontak));
                }
                btnCopyKontak?.classList.toggle('hidden', !snapshot.kontak);

                const emailValue = (byId('user_email')?.value || '').trim();
                const emailEl = byId('previewEmail');
                const btnCopyEmail = byId('btnCopyEmail');
                if (emailEl) {
                    emailEl.textContent = emailValue || 'Email belum tersedia';
                    emailEl.classList.toggle('italic', !emailValue);
                }
                btnCopyEmail?.classList.toggle('hidden', !emailValue);

                const websiteLink = byId('previewWebsiteLink');
                const websiteText = byId('previewWebsiteText');
                const websiteEmpty = byId('previewWebsiteEmpty');

                if (snapshot.website) {
                    websiteEmpty?.classList.add('hidden');
                    if (isValidHttpUrl(snapshot.website)) {
                        websiteLink.href = snapshot.website;
                        websiteLink.textContent = snapshot.website.replace(/^https?:\/\//i, '');
                        websiteLink.classList.remove('hidden');
                        websiteText.classList.add('hidden');
                    } else {
                        websiteText.textContent = snapshot.website;
                        websiteText.classList.remove('hidden');
                        websiteLink.classList.add('hidden');
                    }
                } else {
                    websiteLink.classList.add('hidden');
                    websiteText.classList.add('hidden');
                    websiteEmpty?.classList.remove('hidden');
                }
            }

            async function copyTextToClipboard(text, buttonEl) {
                if (!text || !buttonEl) return;

                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(text);
                    } else {
                        const textarea = document.createElement('textarea');
                        textarea.value = text;
                        textarea.setAttribute('readonly', '');
                        textarea.style.position = 'fixed';
                        textarea.style.opacity = '0';
                        document.body.appendChild(textarea);
                        textarea.select();
                        document.execCommand('copy');
                        document.body.removeChild(textarea);
                    }

                    const originalLabel = buttonEl.dataset.originalLabel || buttonEl.textContent;
                    buttonEl.dataset.originalLabel = originalLabel;
                    buttonEl.textContent = 'Tersalin';
                    buttonEl.classList.add('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
                    buttonEl.classList.remove('bg-slate-100', 'text-slate-700', 'border-slate-200');

                    window.clearTimeout(buttonEl._copyTimer);
                    buttonEl._copyTimer = window.setTimeout(() => {
                        buttonEl.textContent = originalLabel;
                        buttonEl.classList.remove('bg-emerald-50', 'text-emerald-700', 'border-emerald-200');
                        buttonEl.classList.add('bg-slate-100', 'text-slate-700', 'border-slate-200');
                    }, 2000);
                } catch (err) {
                    console.error('Clipboard copy failed:', err);
                    showAlert('Gagal menyalin ke clipboard.', 'error');
                }
            }

            function renderLastUpdated() {
                let formatted = state.profile?.updated_at_formatted || '';

                if (!formatted && state.profile?.updated_at) {
                    const parsedDate = new Date(state.profile.updated_at);
                    if (!Number.isNaN(parsedDate.getTime())) {
                        formatted = parsedDate.toLocaleString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                    }
                }

                ['profileLastUpdated', 'previewLastUpdated'].forEach(id => {
                    const el = byId(id);
                    if (!el) return;
                    if (formatted) {
                        el.textContent = `Terakhir diperbarui: ${formatted}`;
                        el.classList.remove('hidden');
                    } else {
                        el.textContent = '';
                        el.classList.add('hidden');
                    }
                });
            }

            function focusEditProfileForm() {
                const formEl = byId('profileForm');
                formEl?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                const firstEmptyId = PROFILE_INPUT_IDS.find(id => !(byId(id)?.value || '').trim());
                byId(firstEmptyId || 'nama_organisasi')?.focus();
            }

            function syncLiveProfileUI() {
                updateCharacterCounters();
                const snapshot = getSnapshot();
                renderProfileCompleteness(snapshot);
                renderProfilePreview(snapshot);
                updateUnsavedIndicators();
            }

            // ── Logo Section, Drag & Drop, Crop 1:1 & Draft Preview (PBI-09) ──
            function clearCroppedDraft() {
                if (state.pendingCroppedObjectUrl) {
                    URL.revokeObjectURL(state.pendingCroppedObjectUrl);
                    state.pendingCroppedObjectUrl = '';
                }
                state.pendingCroppedFile = null;
                state.pendingCroppedDims = null;
            }

            function clearLogoDraft() {
                clearCroppedDraft();
                if (state.pendingLogoObjectUrl) {
                    URL.revokeObjectURL(state.pendingLogoObjectUrl);
                    state.pendingLogoObjectUrl = '';
                }
                state.pendingLogoFile = null;
                state.pendingLogoDims = null;
                state.cropSquareEnabled = false;
                const cropCheckbox = byId('chkCropSquareLogo');
                if (cropCheckbox) cropCheckbox.checked = false;
                byId('logoFileInput').value = '';
            }

            function createCenterSquareCroppedFile(file, sourceUrl) {
                return new Promise((resolve, reject) => {
                    const img = new Image();
                    img.onload = () => {
                        const side = Math.min(img.naturalWidth, img.naturalHeight);
                        const sx = Math.floor((img.naturalWidth - side) / 2);
                        const sy = Math.floor((img.naturalHeight - side) / 2);
                        const canvas = document.createElement('canvas');
                        canvas.width = side;
                        canvas.height = side;
                        const ctx = canvas.getContext('2d');
                        if (!ctx) {
                            reject(new Error('Canvas tidak tersedia.'));
                            return;
                        }
                        ctx.drawImage(img, sx, sy, side, side, 0, 0, side, side);
                        const mimeType = file.type === 'image/jpeg' ? 'image/jpeg' : 'image/png';
                        canvas.toBlob(blob => {
                            if (!blob) {
                                reject(new Error('Gagal memotong gambar logo.'));
                                return;
                            }
                            const croppedFile = new File([blob], file.name, { type: mimeType });
                            resolve({
                                file: croppedFile,
                                url: URL.createObjectURL(croppedFile),
                                dims: { width: side, height: side }
                            });
                        }, mimeType, 0.92);
                    };
                    img.onerror = () => reject(new Error('Gagal membaca gambar untuk crop.'));
                    img.src = sourceUrl;
                });
            }

            async function handleCropSquareToggle(event) {
                const enabled = Boolean(event.target.checked);
                state.cropSquareEnabled = enabled;

                if (!enabled) {
                    clearCroppedDraft();
                    renderLogoSection(state.profile);
                    return;
                }

                if (!state.pendingLogoFile || !state.pendingLogoObjectUrl) return;

                try {
                    clearCroppedDraft();
                    const result = await createCenterSquareCroppedFile(state.pendingLogoFile, state.pendingLogoObjectUrl);
                    state.pendingCroppedFile = result.file;
                    state.pendingCroppedObjectUrl = result.url;
                    state.pendingCroppedDims = result.dims;
                    renderLogoSection(state.profile);
                } catch (err) {
                    console.error('Crop logo error:', err);
                    state.cropSquareEnabled = false;
                    event.target.checked = false;
                    showAlert('Gagal memotong gambar ke rasio 1:1. Menggunakan gambar asli.', 'error');
                    renderLogoSection(state.profile);
                }
            }

            function formatFileSize(bytes) {
                if (bytes < 1024 * 1024) {
                    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
                }
                return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
            }

            function setLogoPanelState(mode) {
                const panels = {
                    draft: byId('logoDraftState'),
                    active: byId('logoActiveState'),
                    empty: byId('logoEmptyState'),
                    uploading: byId('logoUploadingState')
                };

                Object.entries(panels).forEach(([key, el]) => {
                    el.classList.toggle('hidden', key !== mode);
                });
            }

            function renderLogoSection(data) {
                const draftLogo = getActiveDraftLogo();
                const cropToggleWrap = byId('logoCropToggleWrap');

                if (draftLogo) {
                    byId('logoDraftPreview').src = draftLogo.url;
                    const draftSquare = byId('logoDraftSquarePreview');
                    const draftCircle = byId('logoDraftCirclePreview');
                    if (draftSquare) draftSquare.src = draftLogo.url;
                    if (draftCircle) draftCircle.src = draftLogo.url;
                    const dimLabel = draftLogo.dims
                        ? ` • ${draftLogo.dims.width}×${draftLogo.dims.height} px`
                        : '';
                    const cropTag = draftLogo.cropped ? ' • 1:1' : '';
                    byId('logoDraftMeta').textContent = `${draftLogo.file.name} (${formatFileSize(draftLogo.file.size)}${dimLabel}${cropTag})`;

                    const isNonSquare = Boolean(state.pendingLogoDims && state.pendingLogoDims.width !== state.pendingLogoDims.height);
                    cropToggleWrap?.classList.toggle('hidden', !isNonSquare);
                    setLogoPanelState('draft');
                } else if (data && data.logo_url) {
                    cropToggleWrap?.classList.add('hidden');
                    state.savedLogoUrl = `${data.logo_url}?t=${Date.now()}`;
                    byId('logoPreview').src = state.savedLogoUrl;
                    const activeSquare = byId('logoActiveSquarePreview');
                    const activeCircle = byId('logoActiveCirclePreview');
                    if (activeSquare) activeSquare.src = state.savedLogoUrl;
                    if (activeCircle) activeCircle.src = state.savedLogoUrl;
                    setLogoPanelState('active');
                } else {
                    cropToggleWrap?.classList.add('hidden');
                    state.savedLogoUrl = '';
                    setLogoPanelState('empty');
                }

                syncLiveProfileUI();
            }

            function triggerLogoUpload() {
                if (state.isUploadingLogo || state.isDeletingLogo) return;
                byId('logoFileInput').click();
            }

            function processSelectedLogoFile(file) {
                if (!file || state.isUploadingLogo) return;

                if (!ALLOWED_LOGO_TYPES.includes(file.type)) {
                    showAlert('Format file tidak valid. Logo wajib berformat JPG atau PNG.', 'error');
                    byId('logoFileInput').value = '';
                    return;
                }

                if (file.size > MAX_LOGO_BYTES) {
                    showAlert('Ukuran file melebihi batas 2 MB. Silakan pilih gambar yang lebih kecil.', 'error');
                    byId('logoFileInput').value = '';
                    return;
                }

                const objectUrl = URL.createObjectURL(file);
                const probeImg = new Image();

                probeImg.onload = () => {
                    const width = probeImg.naturalWidth;
                    const height = probeImg.naturalHeight;

                    if (width < MIN_LOGO_DIM || height < MIN_LOGO_DIM || width > MAX_LOGO_DIM || height > MAX_LOGO_DIM) {
                        URL.revokeObjectURL(objectUrl);
                        byId('logoFileInput').value = '';
                        showAlert(`Dimensi gambar (${width}×${height} px) tidak sesuai. Logo wajib berukuran minimal ${MIN_LOGO_DIM}×${MIN_LOGO_DIM} px dan maksimal ${MAX_LOGO_DIM}×${MAX_LOGO_DIM} px.`, 'error');
                        return;
                    }

                    clearLogoDraft();
                    state.pendingLogoFile = file;
                    state.pendingLogoObjectUrl = objectUrl;
                    state.pendingLogoDims = { width, height };
                    renderLogoSection(state.profile);
                };

                probeImg.onerror = () => {
                    URL.revokeObjectURL(objectUrl);
                    byId('logoFileInput').value = '';
                    showAlert('File gambar tidak dapat dibaca atau rusak. Silakan pilih file JPG atau PNG lain.', 'error');
                };

                probeImg.src = objectUrl;
            }

            function handleLogoFileSelected(event) {
                const fileInput = event.target;
                if (!fileInput.files || fileInput.files.length === 0) return;
                processSelectedLogoFile(fileInput.files[0]);
            }

            async function handleSaveLogoDraft() {
                const draftLogo = getActiveDraftLogo();
                if (!draftLogo || state.isUploadingLogo) return;

                state.isUploadingLogo = true;
                const btn = byId('btnSaveLogoDraft');
                const spinner = byId('uploadLogoSpinner');
                const btnText = byId('uploadLogoBtnText');

                btn.disabled = true;
                spinner.classList.remove('hidden');
                btnText.textContent = 'Mengunggah...';
                setLogoPanelState('uploading');

                const formData = new FormData();
                formData.append('logo', draftLogo.file);

                try {
                    const response = await getApiClient().post(API_LOGO, formData, {
                        headers: { 'Content-Type': 'multipart/form-data' }
                    });

                    if (response.data && response.data.success) {
                        clearLogoDraft();
                        state.profile = { ...state.profile, ...response.data.data };
                        showAlert('Logo organisasi berhasil diunggah!', 'success');
                        renderLogoSection(state.profile);
                    } else {
                        clearLogoDraft();
                        showAlert(response.data?.message || 'Gagal mengunggah logo. Logo sebelumnya tetap dipertahankan.', 'error');
                        renderLogoSection(state.profile);
                    }
                } catch (error) {
                    console.error('Upload logo error:', error);
                    clearLogoDraft();
                    const errors = error.response?.data?.errors;
                    const msg = errors?.logo?.[0] || error.response?.data?.message || 'Terjadi kesalahan saat mengunggah logo. Logo sebelumnya tetap dipertahankan.';
                    showAlert(msg, 'error');
                    renderLogoSection(state.profile);
                } finally {
                    state.isUploadingLogo = false;
                    btn.disabled = false;
                    spinner.classList.add('hidden');
                    btnText.textContent = 'Simpan Logo';
                }
            }

            function handleCancelLogoDraft() {
                if (state.isUploadingLogo) return;
                clearLogoDraft();
                renderLogoSection(state.profile);
            }

            // ── API: Fetch, Update & Delete Logo ──────────────────────
            function populateProfileForm(data) {
                byId('user_email').value = data.email || '';
                PROFILE_INPUT_IDS.forEach(id => {
                    byId(id).value = data[id] || '';
                });

                if (data.nama_organisasi) {
                    byId('navUserName').textContent = data.nama_organisasi;
                }

                state.savedForm = getFormValues();
                clearValidationErrors();
                syncLiveProfileUI();
            }

            async function fetchProfileData() {
                byId('profileErrorState').classList.add('hidden');
                byId('profileContent').classList.add('hidden');
                byId('loadingSkeleton').classList.remove('hidden');

                try {
                    const response = await getApiClient().get(API_PROFILE, {
                        params: { _t: Date.now() },
                        headers: { 'Cache-Control': 'no-cache' }
                    });

                    if (response.data && response.data.success && response.data.data) {
                        state.profile = response.data.data;
                        populateProfileForm(state.profile);
                        renderLogoSection(state.profile);
                        byId('profileContent').classList.remove('hidden');
                    } else {
                        const msg = response.data?.message || 'Gagal memuat profil organisasi.';
                        byId('profileErrorMessage').textContent = msg;
                        byId('profileErrorState').classList.remove('hidden');
                        showAlert(msg, 'error');
                    }
                } catch (error) {
                    console.error('Fetch profile error:', error);
                    const msg = error.response?.data?.message || 'Terjadi kesalahan saat memuat data profil. Silakan periksa koneksi Anda dan coba muat ulang.';
                    byId('profileErrorMessage').textContent = msg;
                    byId('profileErrorState').classList.remove('hidden');
                    showAlert(msg, 'error');
                } finally {
                    byId('loadingSkeleton').classList.add('hidden');
                }
            }

            function getChangedFieldLabels(values) {
                if (!state.savedForm) return [];
                return PROFILE_INPUT_IDS
                    .filter(id => values[id] !== state.savedForm[id])
                    .map(id => PROFILE_FIELD_LABELS[id]);
            }

            function openSaveConfirmModal(payload, changedLabels) {
                state.lastFocusedElement = document.activeElement;
                state.pendingSavePayload = payload;
                byId('saveConfirmChangedFields').textContent = changedLabels.join(', ');
                byId('saveProfileConfirmModal').classList.remove('hidden');
                byId('btnConfirmSaveProfile')?.focus();
            }

            function closeSaveConfirmModal() {
                state.pendingSavePayload = null;
                byId('saveProfileConfirmModal').classList.add('hidden');
                state.lastFocusedElement?.focus?.();
                state.lastFocusedElement = null;
            }

            function handleUpdateProfile(event) {
                event.preventDefault();
                if (state.isSavingProfile) return;

                clearValidationErrors();
                const values = getFormValues();
                const clientErrors = validateProfileForm(values);

                if (Object.keys(clientErrors).length > 0) {
                    displayValidationErrors(clientErrors);
                    showAlert('Mohon periksa kembali kolom input formulir Anda.', 'error');
                    const firstInvalidId = Object.keys(clientErrors)[0];
                    byId(firstInvalidId)?.focus();
                    return;
                }

                const changedLabels = getChangedFieldLabels(values);
                if (changedLabels.length === 0) {
                    showAlert('Tidak ada perubahan profil baru untuk disimpan.', 'success');
                    return;
                }

                const payload = {
                    nama_organisasi: values.nama_organisasi,
                    bidang_usaha: values.bidang_usaha || null,
                    kontak: values.kontak || null,
                    website: values.website || null,
                    kota: values.kota || null,
                    alamat: values.alamat || null,
                    deskripsi: values.deskripsi || null
                };

                openSaveConfirmModal(payload, changedLabels);
            }

            async function executeSaveProfile() {
                const payload = state.pendingSavePayload;
                if (!payload || state.isSavingProfile) return;

                closeSaveConfirmModal();

                const btn = byId('btnSaveProfile');
                const resetBtn = byId('btnResetChanges');
                const spinner = byId('saveSpinner');
                const btnText = byId('saveBtnText');

                state.isSavingProfile = true;
                btn.disabled = true;
                if (resetBtn) resetBtn.disabled = true;
                spinner.classList.remove('hidden');
                btnText.textContent = 'Menyimpan...';

                try {
                    const response = await getApiClient().put(API_PROFILE, payload);

                    if (response.data && response.data.success) {
                        state.profile = response.data.data;
                        PROFILE_INPUT_IDS.forEach(id => {
                            byId(id).value = state.profile[id] || '';
                        });
                        state.savedForm = getFormValues();
                        byId('navUserName').textContent = state.profile.nama_organisasi || payload.nama_organisasi;
                        showAlert('Profil organisasi berhasil diperbarui!', 'success');
                        syncLiveProfileUI();
                    } else {
                        showAlert('Gagal memperbarui profil.', 'error');
                    }
                } catch (error) {
                    console.error('Update profile error:', error);
                    if (error.response && error.response.status === 422) {
                        const backendErrors = error.response.data.errors || {};
                        displayValidationErrors(backendErrors);
                        showAlert('Mohon periksa kembali kolom input formulir Anda.', 'error');
                        const firstBackendErrKey = Object.keys(backendErrors)[0];
                        if (firstBackendErrKey) byId(firstBackendErrKey)?.focus();
                    } else {
                        showAlert(error.response?.data?.message || 'Terjadi kesalahan saat menyimpan profil.', 'error');
                    }
                } finally {
                    state.isSavingProfile = false;
                    btn.disabled = false;
                    if (resetBtn) resetBtn.disabled = false;
                    spinner.classList.add('hidden');
                    btnText.textContent = 'Simpan Perubahan Profil';
                }
            }

            function handleResetChanges() {
                if (state.isSavingProfile) return;
                if (state.savedForm) {
                    PROFILE_INPUT_IDS.forEach(id => {
                        byId(id).value = state.savedForm[id] || '';
                    });
                }
                clearLogoDraft();
                clearValidationErrors();
                renderLogoSection(state.profile);
                closeAlert();
            }

            // ── Modals: Hapus Logo & Peringatan Belum Disimpan ────────
            function openDeleteLogoModal() {
                if (state.isUploadingLogo || state.isDeletingLogo) return;
                state.lastFocusedElement = document.activeElement;
                byId('deleteLogoModal').classList.remove('hidden');
                byId('btnCancelDeleteLogo')?.focus();
            }

            function closeDeleteLogoModal() {
                if (state.isDeletingLogo) return;
                byId('deleteLogoModal').classList.add('hidden');
                state.lastFocusedElement?.focus?.();
                state.lastFocusedElement = null;
            }

            async function handleDeleteLogoConfirm() {
                if (state.isDeletingLogo) return;

                const btn = byId('btnConfirmDeleteLogo');
                const spinner = byId('deleteLogoSpinner');
                const btnText = byId('deleteLogoBtnText');

                state.isDeletingLogo = true;
                btn.disabled = true;
                spinner.classList.remove('hidden');
                btnText.textContent = 'Menghapus...';

                try {
                    const response = await getApiClient().delete(API_LOGO);

                    if (response.data && response.data.success) {
                        state.profile = {
                            ...state.profile,
                            logo_path: null,
                            logo_url: null,
                            updated_at: response.data.data?.updated_at ?? state.profile?.updated_at,
                            updated_at_formatted: response.data.data?.updated_at_formatted ?? state.profile?.updated_at_formatted
                        };
                        showAlert('Logo organisasi berhasil dihapus.', 'success');
                        renderLogoSection(state.profile);
                        byId('deleteLogoModal').classList.add('hidden');
                    } else {
                        showAlert('Gagal menghapus logo.', 'error');
                    }
                } catch (error) {
                    console.error('Delete logo error:', error);
                    showAlert(error.response?.data?.message || 'Terjadi kesalahan saat menghapus logo.', 'error');
                } finally {
                    state.isDeletingLogo = false;
                    btn.disabled = false;
                    spinner.classList.add('hidden');
                    btnText.textContent = 'Ya, Hapus';
                }
            }

            function openUnsavedModal(targetUrl) {
                state.lastFocusedElement = document.activeElement;
                state.pendingNavigationUrl = targetUrl;
                byId('unsavedChangesModal').classList.remove('hidden');
                byId('btnStayOnPage')?.focus();
            }

            function closeUnsavedModal() {
                state.pendingNavigationUrl = null;
                byId('unsavedChangesModal').classList.add('hidden');
                state.lastFocusedElement?.focus?.();
                state.lastFocusedElement = null;
            }

            function confirmLeavePage() {
                const targetUrl = state.pendingNavigationUrl;
                state.bypassUnloadGuard = true;
                closeUnsavedModal();
                if (targetUrl) {
                    window.location.href = targetUrl;
                }
            }

            function bindLogoDragAndDrop() {
                document.querySelectorAll('[data-logo-drop-target]').forEach(target => {
                    const setDragActive = active => {
                        target.classList.toggle('ring-2', active);
                        target.classList.toggle('ring-blue-500/40', active);
                        target.classList.toggle('bg-blue-50/80', active);
                    };

                    ['dragenter', 'dragover'].forEach(evtName => {
                        target.addEventListener(evtName, event => {
                            event.preventDefault();
                            event.stopPropagation();
                            setDragActive(true);
                        });
                    });

                    ['dragleave', 'dragend'].forEach(evtName => {
                        target.addEventListener(evtName, event => {
                            event.preventDefault();
                            event.stopPropagation();
                            setDragActive(false);
                        });
                    });

                    target.addEventListener('drop', event => {
                        event.preventDefault();
                        event.stopPropagation();
                        setDragActive(false);

                        const droppedFile = event.dataTransfer?.files?.[0];
                        if (droppedFile) {
                            processSelectedLogoFile(droppedFile);
                        }
                    });
                });
            }

            // ── Bind Event Listeners ──────────────────────────────────
            function bindEvents() {
                byId('profileForm').addEventListener('submit', handleUpdateProfile);
                byId('btnCloseAlert').addEventListener('click', closeAlert);
                byId('btnResetChanges').addEventListener('click', handleResetChanges);
                byId('btnRetryFetchProfile').addEventListener('click', fetchProfileData);
                byId('btnFocusEditForm').addEventListener('click', focusEditProfileForm);
                byId('btnEmptyStartEdit').addEventListener('click', focusEditProfileForm);

                byId('btnTogglePreviewDeskripsi').addEventListener('click', () => {
                    state.isPreviewDescExpanded = !state.isPreviewDescExpanded;
                    renderProfilePreview(getSnapshot());
                });

                byId('btnCopyKontak')?.addEventListener('click', event => {
                    copyTextToClipboard((byId('kontak')?.value || '').trim(), event.currentTarget);
                });

                byId('btnCopyEmail')?.addEventListener('click', event => {
                    copyTextToClipboard((byId('user_email')?.value || '').trim(), event.currentTarget);
                });

                PROFILE_INPUT_IDS.forEach(id => {
                    const el = byId(id);
                    if (!el) return;

                    const onFieldChange = () => {
                        const rawLen = (el.value || '').length;
                        if (id === 'nama_organisasi' && rawLen > MAX_NAMA_LEN) {
                            setFieldError(id, `Nama organisasi maksimal ${MAX_NAMA_LEN} karakter.`);
                        } else if (id === 'deskripsi' && rawLen > MAX_DESKRIPSI_LEN) {
                            setFieldError(id, `Deskripsi maksimal ${MAX_DESKRIPSI_LEN} karakter.`);
                        } else {
                            setFieldError(id, '');
                        }
                        syncLiveProfileUI();
                    };

                    el.addEventListener('input', onFieldChange);
                    el.addEventListener('change', onFieldChange);
                });

                byId('logoFileInput').addEventListener('change', handleLogoFileSelected);
                byId('chkCropSquareLogo')?.addEventListener('change', handleCropSquareToggle);
                byId('btnSaveLogoDraft').addEventListener('click', handleSaveLogoDraft);
                byId('btnCancelLogoDraft').addEventListener('click', handleCancelLogoDraft);
                byId('btnTriggerChangeLogo').addEventListener('click', triggerLogoUpload);
                byId('btnOpenDeleteLogo').addEventListener('click', openDeleteLogoModal);
                bindLogoDragAndDrop();

                const dropzone = byId('logoDropzone');
                dropzone.addEventListener('click', triggerLogoUpload);
                dropzone.addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        triggerLogoUpload();
                    }
                });

                byId('btnCancelDeleteLogo').addEventListener('click', closeDeleteLogoModal);
                byId('btnConfirmDeleteLogo').addEventListener('click', handleDeleteLogoConfirm);
                byId('deleteLogoModal').addEventListener('click', event => {
                    if (event.target === event.currentTarget) closeDeleteLogoModal();
                });

                byId('btnStayOnPage').addEventListener('click', closeUnsavedModal);
                byId('btnLeavePage').addEventListener('click', confirmLeavePage);
                byId('unsavedChangesModal').addEventListener('click', event => {
                    if (event.target === event.currentTarget) closeUnsavedModal();
                });

                byId('btnCancelSaveProfile').addEventListener('click', closeSaveConfirmModal);
                byId('btnConfirmSaveProfile').addEventListener('click', executeSaveProfile);
                byId('saveProfileConfirmModal').addEventListener('click', event => {
                    if (event.target === event.currentTarget) closeSaveConfirmModal();
                });

                document.addEventListener('keydown', event => {
                    if (event.key !== 'Escape') return;
                    if (!byId('deleteLogoModal').classList.contains('hidden')) closeDeleteLogoModal();
                    if (!byId('unsavedChangesModal').classList.contains('hidden')) closeUnsavedModal();
                    if (!byId('saveProfileConfirmModal').classList.contains('hidden')) closeSaveConfirmModal();
                });

                document.querySelectorAll('a[data-guard-nav]').forEach(link => {
                    link.addEventListener('click', event => {
                        if (state.isSavingProfile || state.isUploadingLogo) {
                            event.preventDefault();
                            showAlert('Proses penyimpanan sedang berlangsung. Mohon tunggu hingga selesai.', 'error');
                            return;
                        }
                        if (!hasUnsavedChanges()) return;
                        event.preventDefault();
                        openUnsavedModal(link.href);
                    });
                });

                window.addEventListener('beforeunload', event => {
                    if (state.bypassUnloadGuard) return;
                    if (!hasUnsavedChanges() && !state.isSavingProfile && !state.isUploadingLogo) return;
                    event.preventDefault();
                    event.returnValue = '';
                });
                window.addEventListener('pageshow', event => {
                    if (event.persisted) {
                        fetchProfileData();
                    }
                });
            }

            const FLASH_SUCCESS = @json(session('success'));
            const FLASH_ERROR = @json(session('error'));

            document.addEventListener('DOMContentLoaded', () => {
                bindEvents();
                if (FLASH_ERROR) {
                    showAlert(FLASH_ERROR, 'error');
                } else if (FLASH_SUCCESS) {
                    showAlert(FLASH_SUCCESS, 'success');
                }
                fetchProfileData();
            });
        })();
    </script>
</body>
</html>
