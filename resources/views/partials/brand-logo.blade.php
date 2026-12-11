
<a href="{{ $href ?? url('/') }}"
   class="inline-flex items-center gap-2.5 shrink-0">

    <img
        src="{{ asset('images/kerjakita-icon.png') }}"
        alt="Logo KerjaKita"
        class="{{ $imgClass ?? 'h-10 w-10' }} object-contain"
    >

    <span class="font-extrabold text-xl tracking-tight text-slate-900">
        KerjaKita
    </span>

</a>


