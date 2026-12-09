<article class="mt-4 rounded-2xl border border-slate-200 bg-white p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h3 class="text-lg font-extrabold text-slate-900">{{ $s['name'] }}</h3>
            <p class="text-xs font-semibold text-slate-500">{{ $s['country_bn'] ?? '' }} · {{ $s['level'] }}</p>
        </div>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $s['status'] }}</span>
    </div>
    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-xs font-semibold text-slate-500">কী কী দেয়</dt><dd class="mt-0.5 text-slate-800">{{ $s['covers'] }}</dd></div>
        <div><dt class="text-xs font-semibold text-slate-500">বাংলাদেশিদের জন্য</dt><dd class="mt-0.5 text-slate-800">{{ $s['bd'] }}</dd></div>
    </dl>
    <a href="{{ $s['url'] }}" target="_blank" rel="noopener" class="mt-4 inline-block text-sm font-bold text-slate-900 underline underline-offset-4">অফিসিয়াল পাতা ↗</a>
</article>
