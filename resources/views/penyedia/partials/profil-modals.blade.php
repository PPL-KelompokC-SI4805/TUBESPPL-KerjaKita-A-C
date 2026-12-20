<!-- MODAL KONFIRMASI HAPUS LOGO -->
<div id="deleteLogoModal" role="dialog" aria-modal="true" aria-labelledby="deleteLogoModalTitle"
    class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl border border-slate-100">
        <h3 id="deleteLogoModalTitle" class="text-base font-bold text-slate-900 text-center mb-1">Hapus Logo Organisasi?</h3>
        <p class="text-xs text-slate-500 text-center mb-6">
            Apakah Anda yakin ingin menghapus logo ini? File akan dihapus dari server dan Anda dapat mengunggah logo baru kapan saja.
        </p>
        <div class="flex items-center gap-2">
            <button type="button" id="btnCancelDeleteLogo"
                class="w-1/2 py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Batal</button>
            <button type="button" id="btnConfirmDeleteLogo"
                class="w-1/2 py-2.5 px-4 bg-red-600 hover:bg-red-700 disabled:opacity-60 disabled:cursor-not-allowed text-white font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5 shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">
                <span id="deleteLogoSpinner" class="spinner hidden" aria-hidden="true"></span>
                <span id="deleteLogoBtnText">Ya, Hapus</span>
            </button>
        </div>
    </div>
</div>

<!-- MODAL PERINGATAN PERUBAHAN BELUM DISIMPAN -->
<div id="unsavedChangesModal" role="dialog" aria-modal="true" aria-labelledby="unsavedChangesModalTitle"
    class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl border border-slate-100">
        <div class="w-11 h-11 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center mx-auto mb-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1.5 1.5 0 004.09 19h15.82a1.5 1.5 0 001.3-2.14l-7.5-13a1.5 1.5 0 00-2.6 0z" />
            </svg>
        </div>
        <h3 id="unsavedChangesModalTitle" class="text-base font-bold text-slate-900 text-center mb-1">Perubahan Belum Disimpan</h3>
        <p class="text-xs text-slate-500 text-center mb-6 leading-relaxed">
            Anda memiliki perubahan profil atau logo yang belum disimpan. Yakin ingin meninggalkan halaman ini?
        </p>
        <div class="flex items-center gap-2">
            <button type="button" id="btnStayOnPage"
                class="w-1/2 py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Tetap di Halaman</button>
            <button type="button" id="btnLeavePage"
                class="w-1/2 py-2.5 px-4 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs rounded-xl transition shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2">Tinggalkan</button>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI SIMPAN PERUBAHAN PROFIL (PBI-08) -->
<div id="saveProfileConfirmModal" role="dialog" aria-modal="true" aria-labelledby="saveProfileConfirmTitle"
    class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-[1px] flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl p-6 max-w-sm w-full shadow-2xl border border-slate-100">
        <div class="w-11 h-11 rounded-2xl bg-blue-50 border border-blue-200 text-blue-600 flex items-center justify-center mx-auto mb-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>
        <h3 id="saveProfileConfirmTitle" class="text-base font-bold text-slate-900 text-center mb-1">Simpan Perubahan Profil?</h3>
        <p class="text-xs text-slate-500 text-center mb-3 leading-relaxed">
            Perubahan pada informasi organisasi berikut akan langsung diperbarui dan tampil di lowongan Anda:
        </p>
        <p id="saveConfirmChangedFields" class="text-[11px] font-semibold text-blue-800 bg-blue-50 border border-blue-100 rounded-xl px-3 py-2 text-center mb-5"></p>
        <div class="flex items-center gap-2">
            <button type="button" id="btnCancelSaveProfile"
                class="w-1/2 py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Batal</button>
            <button type="button" id="btnConfirmSaveProfile"
                class="w-1/2 py-2.5 px-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs rounded-xl transition shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Ya, Simpan</button>
        </div>
    </div>
</div>
