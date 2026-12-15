<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.study-hero', ['kicker' => e($en).' · Free tool', 'heading' => $bn, 'lead' => $about])

    <div data-tool="{{ $slug }}" data-props="{{ json_encode($props, JSON_UNESCAPED_UNICODE) }}" class="mt-8 min-h-[30rem] rounded-3xl border border-slate-200 bg-white p-5 md:p-8">
        <p class="text-sm text-slate-500">টুলটি লোড হচ্ছে…</p>
    </div>

    @if ($slug === 'bank-statement-calculator')
        @include('seo.partials.bank-statement-guide')
    @endif

    @include('seo.partials.study-disclaimer')

    <nav class="mt-10" aria-label="অন্য টুল">
        <h2 class="text-lg font-extrabold text-slate-900">অন্য টুল</h2>
        <div class="mt-4 flex flex-wrap gap-2 text-sm font-semibold">
            @foreach ($tools as $key => [$name])
                @continue($key === $slug)
                <a href="/study-abroad/tools/{{ $key }}" class="rounded-full border border-slate-300 px-4 py-2 text-slate-800 hover:border-slate-500">{{ $name }}</a>
            @endforeach
        </div>
    </nav>
</div>
