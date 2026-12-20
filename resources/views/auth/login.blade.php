@extends('auth.layout')

@section('title', 'Masuk')

@section('content')
    <div class="text-center mb-6">
        <img
            src="{{ asset('images/kerjakita-icon.png') }}"
            alt="Logo KerjaKita"
            class="h-20 w-20 object-contain mx-auto mb-3"
        >
        <h1 class="text-2xl font-bold text-slate-800">Masuk ke KerjaKita</h1>
        <p class="text-xs text-slate-500 mt-1">Portal Karir & Magang Mahasiswa</p>
    </div>

    @if (session('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-xs text-green-700 font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->has('email'))
        <div dusk="login-error" class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-600 font-medium">
            {{ $errors->first('email') }}
        </div>
    @endif

    <form action="{{ url('/login') }}" method="POST" class="space-y-4" data-loading>
        @csrf
        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                placeholder="nama@student.telkomuniversity.ac.id"
                class="w-full px-3.5 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none {{ $errors->has('email') ? 'border-red-400 bg-red-50/40' : 'border-slate-300' }}">
        </div>

        @include('auth.partials.password-input', [
            'id' => 'password',
            'name' => 'password',
            'label' => 'Kata Sandi',
            'forgotLink' => true,
        ])

        <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl transition shadow">
            Masuk
        </button>
    </form>

    <p class="text-center text-xs text-slate-600 mt-6">
        Belum punya akun? <a href="{{ route('register') }}" class="text-blue-600 font-bold hover:underline">Daftar di sini</a>
    </p>
@endsection
