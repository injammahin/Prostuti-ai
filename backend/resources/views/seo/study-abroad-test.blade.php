@php($source = fn (string $url): string => parse_url($url, PHP_URL_HOST))
<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.study-hero', ['kicker' => e($test['full']).' · Bangladesh', 'heading' => "{$test['name']} গাইড: ফি, সময়, স্কোর ও প্রস্তুতি", 'lead' => $test['summary']])

    <section class="mt-10">
        <h2 class="text-xl font-extrabold text-slate-900 md:text-2xl">মূল তথ্য</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            @foreach ($test['facts'] as [$label, $value, $url])
                <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-slate-500">{{ $label }}</h3>
                    <p class="mt-2 font-bold leading-relaxed text-slate-900">{{ $value }}</p>
                    <a href="{{ $url }}" target="_blank" rel="noopener nofollow" class="mt-auto pt-3 text-xs font-semibold text-slate-500 underline underline-offset-4">সূত্র: {{ $source($url) }} ↗</a>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mt-10">
        <h2 class="text-xl font-extrabold text-slate-900">প্রস্তুতির টিপস</h2>
        <ul class="mt-4 space-y-2 text-sm leading-relaxed text-slate-700">
            @foreach ($test['tips'] as $tip)<li class="rounded-xl bg-white p-4 ring-1 ring-slate-200">{{ $tip }}</li>@endforeach
        </ul>
        @if ($slug === 'ielts')
            <a href="/study-abroad/tools/ielts-band-calculator" class="mt-6 inline-flex rounded-full bg-abroad-ink px-5 py-2.5 text-sm font-bold text-white hover:bg-abroad-blue">IELTS ব্যান্ড ক্যালকুলেটর →</a>
            <p class="mt-5 max-w-3xl leading-relaxed text-slate-700 [&_a]:font-bold [&_a]:text-abroad-blue [&_a]:underline">আপনার কত ব্যান্ড লাগবে তা বিশ্ববিদ্যালয় ও প্রোগ্রামের ওপর নির্ভর করে, তাই আগে লক্ষ্যের তালিকা করুন। শুরু করতে পারেন <a href="/study-abroad/usa/universities">যুক্তরাষ্ট্রের</a>, <a href="/study-abroad/uk/universities">যুক্তরাজ্যের</a> বা <a href="/study-abroad/canada/universities">কানাডার বিশ্ববিদ্যালয়</a> দিয়ে। শুধু মোট ব্যান্ড নয়, প্রতিটি অংশের ন্যূনতম ব্যান্ডও দেখে নিন। প্রস্তুতির জন্য আছে ইংরেজিতে লেখা <a href="/study-abroad/en/guides/ielts-60-day-study-plan">৬০ দিনের IELTS রুটিন</a> এবং <a href="/study-abroad/en/guides/ielts-or-pte-which-is-easier">IELTS ও PTE-র তুলনা</a>।</p>
        @endif
    </section>

    <section class="mt-10">
        <h2 class="text-xl font-extrabold text-slate-900">অফিসিয়াল লিংক</h2>
        <ul class="mt-4 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
            @foreach ($test['links'] as [$label, $url])
                <li><a href="{{ $url }}" target="_blank" rel="noopener" class="flex justify-between gap-4 p-4 text-sm font-semibold text-slate-800 hover:bg-slate-50"><span>{{ $label }}</span><span class="text-xs text-slate-400">{{ $source($url) }} ↗</span></a></li>
            @endforeach
        </ul>
    </section>

    @include('seo.partials.study-disclaimer')
    @include('seo.partials.study-faq')

    <nav class="mt-10 flex flex-wrap gap-2 text-sm font-semibold" aria-label="অন্য পরীক্ষা">
        @foreach ($tests as $key => $other)
            @continue($key === $slug)
            <a href="/study-abroad/{{ $key }}" class="rounded-full border border-slate-300 px-4 py-2 text-slate-800 hover:border-slate-500">{{ $other['name'] }} গাইড</a>
        @endforeach
    </nav>
</div>
