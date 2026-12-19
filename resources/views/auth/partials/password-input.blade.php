{{--
    Kolom kata sandi dengan tombol tampilkan/sembunyikan.
    Parameter: $id, $name, $label
    Opsional : $strength (bool), $matchWith (id kolom kata sandi asli), $forgotLink (bool),
               $autocomplete, $errorKey
--}}
@php
    $strength  = $strength ?? false;
    $matchWith = $matchWith ?? null;
    $errorKey  = $errorKey ?? $name;
@endphp

<div>
    <div class="flex justify-between items-center mb-1">
        <label for="{{ $id }}" class="block text-xs font-bold text-slate-700">{{ $label }}</label>
        @if ($forgotLink ?? false)
            <a href="{{ route('password.request') }}" class="text-xs text-blue-600 font-semibold hover:underline">
                Lupa kata sandi?
            </a>
        @endif
    </div>

    <div class="relative">
        <input type="password" id="{{ $id }}" name="{{ $name }}" required placeholder="••••••••"
            autocomplete="{{ $autocomplete ?? 'current-password' }}"
            class="w-full pl-3.5 pr-11 py-2.5 text-sm border rounded-xl focus:ring-2 focus:ring-blue-500 outline-none {{ $errors->has($errorKey) ? 'border-red-400 bg-red-50/40' : 'border-slate-300' }}">
        <button type="button" data-toggle-password="{{ $id }}" aria-label="Tampilkan kata sandi"
            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-blue-600 transition">
            <svg data-icon="show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 010-.64C3.42 7.51 7.36 4.5 12 4.5c4.64 0 8.57 3 9.96 7.18.07.2.07.43 0 .64C20.58 16.49 16.64 19.5 12 19.5c-4.64 0-8.57-3-9.96-7.18z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <svg data-icon="hide" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.22A10.48 10.48 0 002.04 12c1.38 4.18 5.32 7.5 9.96 7.5 1.99 0 3.86-.58 5.43-1.58M6.23 6.23A10.45 10.45 0 0112 4.5c4.64 0 8.57 3 9.96 7.18a10.5 10.5 0 01-4.19 5.29M6.23 6.23L3 3m3.23 3.23l3.65 3.65m7.89 7.89L21 21m-3.23-3.23l-3.65-3.65m0 0a3 3 0 10-4.24-4.24m4.24 4.24L9.88 9.88"/>
            </svg>
        </button>
    </div>

    @if ($strength)
        <div data-strength-for="{{ $id }}" class="hidden mt-2">
            <div class="flex gap-1">
                <span data-bar class="h-1.5 flex-1 rounded-full bg-slate-200"></span>
                <span data-bar class="h-1.5 flex-1 rounded-full bg-slate-200"></span>
                <span data-bar class="h-1.5 flex-1 rounded-full bg-slate-200"></span>
                <span data-bar class="h-1.5 flex-1 rounded-full bg-slate-200"></span>
            </div>
            <p class="text-[11px] text-slate-500 mt-1">Kekuatan: <span data-label class="font-semibold"></span></p>
        </div>
    @endif

    @if ($matchWith)
        <p data-match-for="{{ $matchWith }}" data-match-input="{{ $id }}" class="hidden"></p>
    @endif

    @error($errorKey)
        <p class="text-[11px] text-red-500 mt-1 font-medium">{{ $message }}</p>
    @enderror
</div>
