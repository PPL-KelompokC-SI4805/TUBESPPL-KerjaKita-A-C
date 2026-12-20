@extends('auth.layout')

@section('title', 'Lupa Kata Sandi')
@section('panel_title', 'Lupa kata sandi? Tenang saja.')
@section('panel_subtitle', 'Verifikasi identitas akun Anda, lalu buat kata sandi baru untuk kembali mengakses KerjaKita.')

@section('content')
    <div class="text-center mb-6">
        <div class="w-12 h-12 rounded-xl bg-amber-500 text-white font-bold text-xl flex items-center justify-center mx-auto mb-3">?</div>
        <h1 class="text-2xl font-bold text-slate-800">Atur Ulang Kata Sandi</h1>
        <p class="text-xs text-slate-500 mt-1">Verifikasi akun Anda untuk membuat kata sandi baru</p>
    </div>

    @if ($errors->has('email'))
        <div dusk="reset-error" class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-600 font-medium">
            {{ $errors->first('email') }}
        </div>
    @endif

    <form action="{{ route('password.reset.custom') }}" method="POST" class="space-y-4" data-loading>
        @csrf
        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">Email Terdaftar</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                placeholder="nama@student.telkomuniversity.ac.id"
                class="w-full px-3.5 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none {{ $errors->has('email') ? 'border-red-400 bg-red-50/40' : 'border-slate-300' }}">
        </div>

        <div>
            <label for="nama_terdaftar" class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap / Nama Organisasi Terdaftar</label>
            <input type="text" id="nama_terdaftar" name="nama_terdaftar" value="{{ old('nama_terdaftar') }}" required
                placeholder="Sesuai yang diisi saat registrasi"
                class="w-full px-3.5 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none {{ $errors->has('nama_terdaftar') ? 'border-red-400 bg-red-50/40' : 'border-slate-300' }}">
            <p class="text-[11px] text-slate-400 mt-1">Dipakai untuk memastikan Anda adalah pemilik akun.</p>
            @error('nama_terdaftar')
                <p class="text-[11px] text-red-500 mt-1 font-medium">{{ $message }}</p>
            @enderror
        </div>

        @include('auth.partials.password-input', [
            'id' => 'new_password',
            'name' => 'new_password',
            'label' => 'Kata Sandi Baru (Min. 8 Karakter)',
            'strength' => true,
            'autocomplete' => 'new-password',
        ])

        @include('auth.partials.password-input', [
            'id' => 'new_password_confirmation',
            'name' => 'new_password_confirmation',
            'label' => 'Konfirmasi Kata Sandi Baru',
            'matchWith' => 'new_password',
            'autocomplete' => 'new-password',
        ])

        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl transition shadow">
            Simpan Kata Sandi Baru
        </button>
    </form>

    <p class="text-center text-xs text-slate-600 mt-6">
        Ingat kata sandi Anda? <a href="{{ route('login') }}" class="text-blue-600 font-bold hover:underline">Kembali ke Login</a>
    </p>
@endsection
