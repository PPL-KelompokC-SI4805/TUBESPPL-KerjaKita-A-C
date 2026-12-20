@extends('auth.layout')

@section('title', 'Daftar Akun')
@section('card_width', 'max-w-lg')
@section('panel_title', 'Bergabung dengan KerjaKita hari ini.')
@section('panel_subtitle', 'Daftar sebagai mahasiswa untuk mulai melamar, atau sebagai mitra untuk membuka lowongan dan merekrut talenta kampus.')

@php
    // Kelas input: border merah jika kolom tersebut punya error validasi
    $input = fn (string $field) => 'w-full px-3.5 py-2 text-sm border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none '
        . ($errors->has($field) ? 'border-red-400 bg-red-50/40' : 'border-slate-300');
    $roleLama = old('role', 'mahasiswa');
@endphp

@section('content')
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Daftar Akun KerjaKita</h1>
        <p class="text-xs text-slate-500 mt-1">Pilih peran Anda untuk memulai</p>
    </div>

    <form action="{{ url('/register') }}" method="POST" class="space-y-4" data-loading>
        @csrf

        <!-- Pilihan peran berupa kartu -->
        <fieldset>
            <legend class="block text-xs font-bold text-slate-700 mb-2">Daftar Sebagai *</legend>
            <div class="grid grid-cols-2 gap-3">
                <label class="cursor-pointer">
                    <input type="radio" name="role" value="mahasiswa" class="peer sr-only" {{ $roleLama === 'mahasiswa' ? 'checked' : '' }}>
                    <div dusk="role-mahasiswa" class="h-full p-3.5 rounded-xl border-2 border-slate-200 transition hover:border-blue-300 peer-checked:border-blue-600 peer-checked:bg-blue-50">
                        <span class="text-2xl">🎓</span>
                        <p class="text-sm font-bold text-slate-800 mt-1">Mahasiswa</p>
                        <p class="text-[11px] text-slate-500">Cari magang & lowongan kerja</p>
                    </div>
                </label>
                <label class="cursor-pointer">
                    <input type="radio" name="role" value="penyedia" class="peer sr-only" {{ $roleLama === 'penyedia' ? 'checked' : '' }}>
                    <div dusk="role-penyedia" class="h-full p-3.5 rounded-xl border-2 border-slate-200 transition hover:border-blue-300 peer-checked:border-blue-600 peer-checked:bg-blue-50">
                        <span class="text-2xl">🏢</span>
                        <p class="text-sm font-bold text-slate-800 mt-1">Mitra / Penyedia</p>
                        <p class="text-[11px] text-slate-500">Buka lowongan & rekrut talenta</p>
                    </div>
                </label>
            </div>
            @error('role')
                <p class="text-[11px] text-red-500 mt-1 font-medium">{{ $message }}</p>
            @enderror
        </fieldset>

        <!-- Form Khusus Mahasiswa -->
        <div id="mahasiswaFields" class="space-y-3">
            <div>
                <label for="nama_lengkap" class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" placeholder="Nama Lengkap" class="{{ $input('nama_lengkap') }}">
                @error('nama_lengkap')
                    <p class="text-[11px] text-red-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="nim" class="block text-xs font-bold text-slate-700 mb-1">NIM</label>
                    <input type="text" id="nim" name="nim" value="{{ old('nim') }}" placeholder="NIM" class="{{ $input('nim') }}">
                </div>
                <div>
                    <label for="program_studi" class="block text-xs font-bold text-slate-700 mb-1">Program Studi</label>
                    <input type="text" id="program_studi" name="program_studi" value="{{ old('program_studi') }}" placeholder="Program Studi" class="{{ $input('program_studi') }}">
                </div>
            </div>
            <div>
                <label for="universitas" class="block text-xs font-bold text-slate-700 mb-1">Universitas</label>
                <input type="text" id="universitas" name="universitas" value="{{ old('universitas') }}" placeholder="Universitas" class="{{ $input('universitas') }}">
            </div>
        </div>

        <!-- Form Khusus Penyedia -->
        <div id="penyediaFields" class="space-y-3 hidden">
            <div>
                <label for="nama_organisasi" class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Organisasi *</label>
                <input type="text" id="nama_organisasi" name="nama_organisasi" value="{{ old('nama_organisasi') }}" placeholder="Contoh: Mitra Karir / Nama Organisasi" class="{{ $input('nama_organisasi') }}">
                @error('nama_organisasi')
                    <p class="text-[11px] text-red-500 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="bidang_usaha" class="block text-xs font-bold text-slate-700 mb-1">Bidang Usaha</label>
                <input type="text" id="bidang_usaha" name="bidang_usaha" value="{{ old('bidang_usaha') }}" placeholder="IT & Software Development" class="{{ $input('bidang_usaha') }}">
            </div>
        </div>

        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">Email *</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="email@domain.com" class="{{ $input('email') }}">
            @error('email')
                <p class="text-[11px] text-red-500 mt-1 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-3">
            @include('auth.partials.password-input', [
                'id' => 'password',
                'name' => 'password',
                'label' => 'Kata Sandi (Min. 8) *',
                'strength' => true,
                'autocomplete' => 'new-password',
            ])
            @include('auth.partials.password-input', [
                'id' => 'password_confirmation',
                'name' => 'password_confirmation',
                'label' => 'Konfirmasi Sandi *',
                'matchWith' => 'password',
                'autocomplete' => 'new-password',
            ])
        </div>

        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl transition shadow">
            Daftar Sekarang
        </button>
    </form>

    <p class="text-center text-xs text-slate-600 mt-6">
        Sudah punya akun? <a href="{{ route('login') }}" class="text-blue-600 font-bold hover:underline">Masuk di sini</a>
    </p>
@endsection

@push('scripts')
    <script>
        function toggleRoleFields() {
            const role = document.querySelector('input[name="role"]:checked').value;
            document.getElementById('mahasiswaFields').classList.toggle('hidden', role !== 'mahasiswa');
            document.getElementById('penyediaFields').classList.toggle('hidden', role !== 'penyedia');
        }
        document.querySelectorAll('input[name="role"]').forEach(function (radio) {
            radio.addEventListener('change', toggleRoleFields);
        });
        toggleRoleFields();
    </script>
@endpush
