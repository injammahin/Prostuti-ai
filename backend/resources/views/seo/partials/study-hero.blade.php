<header class="rounded-3xl border border-slate-200 bg-white px-6 py-9 md:px-12 md:py-12">
    <p class="text-xs font-semibold tracking-[.2em] text-slate-500 uppercase">{!! $kicker !!}</p>
    <h1 class="mt-4 max-w-3xl text-[1.9rem] leading-tight font-extrabold text-slate-900 md:text-[2.7rem]">{{ $heading }}</h1>
    <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-600 md:text-lg">{{ $lead }}</p>
    <div class="mt-6 flex flex-wrap gap-3 text-sm">
        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-800 ring-1 ring-emerald-200"><span class="size-1.5 rounded-full bg-emerald-500"></span>সর্বশেষ যাচাই: {{ $checked }}</span>
        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1.5 font-semibold text-slate-700">অফিসিয়াল সূত্রসহ · প্রতি ৩ মাসে পুনর্যাচাই</span>
    </div>
</header>
