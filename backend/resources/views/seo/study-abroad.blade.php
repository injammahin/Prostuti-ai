<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    @include('seo.partials.study-hero', ['kicker' => 'Study Abroad Guide · Bangladesh', 'heading' => 'বিদেশে উচ্চশিক্ষা — সম্পূর্ণ গাইড', 'lead' => 'ভিসার খরচ, ব্যাংক ব্যালান্স, প্রয়োজনীয় কাগজ, স্কলারশিপ, পড়ার সময় কাজ ও পড়া শেষে থাকার সুযোগ — প্রতিটি তথ্য সংশ্লিষ্ট দেশের অফিসিয়াল সূত্র থেকে, লিংকসহ।'])

    <h2 class="mt-12 text-xl font-extrabold text-slate-900 md:text-2xl">দেশভিত্তিক গাইড</h2>
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($countries as $country)
            <a href="/study-abroad/{{ $country['slug'] }}" class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-[0_20px_40px_-24px_rgba(15,23,42,.35)]">
                <span class="text-3xl" aria-hidden="true"><img src="/images/abroad/flags/{{ $country['slug'] }}.svg" alt="" width="36" height="24" loading="lazy" class="h-6 w-9 rounded-[3px] object-cover ring-1 ring-slate-200"></span>
                <h3 class="mt-3 text-lg font-extrabold text-slate-900">{{ $country['in_bn'] }} উচ্চশিক্ষা</h3>
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Study in {{ $country['name_en'] }}</p>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $country['tagline'] }}</p>
                <p class="mt-auto pt-4 text-sm font-bold text-slate-900">গাইড পড়ুন <span class="inline-block transition group-hover:translate-x-1">→</span></p>
            </a>
        @endforeach
    </div>

    <div class="mt-12 grid gap-6 md:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-extrabold text-slate-900">স্কলারশিপ</h2>
            <p class="mt-2 text-sm text-slate-600">বাংলাদেশিদের জন্য সরকারি স্কলারশিপ: যোগ্যতা, সুবিধা ও আবেদনের সময়।</p>
            <div class="mt-4 flex flex-wrap gap-2 text-sm font-semibold">
                <a href="/study-abroad/scholarships" class="rounded-full bg-slate-900 px-4 py-2 text-white hover:bg-slate-700">সব স্কলারশিপ</a>
                <a href="/study-abroad/scholarships/2027" class="rounded-full border border-slate-300 px-4 py-2 text-slate-800 hover:border-slate-500">স্কলারশিপ ২০২৭</a>
            </div>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-extrabold text-slate-900">ইংরেজি ও ভর্তি পরীক্ষা</h2>
            <p class="mt-2 text-sm text-slate-600">ফরম্যাট, সময়, স্কোর ও ফি — অফিসিয়াল সূত্রসহ।</p>
            <div class="mt-4 flex flex-wrap gap-2 text-sm font-semibold">
                @foreach ($tests as $slug => $test)
                    <a href="/study-abroad/{{ $slug }}" class="rounded-full border border-slate-300 px-4 py-2 text-slate-800 hover:border-slate-500">{{ $test['name'] }}</a>
                @endforeach
            </div>
        </section>
    </div>

    <section class="mt-12">
        <div class="flex items-end justify-between gap-4">
            <h2 class="text-xl font-extrabold text-slate-900 md:text-2xl">ফ্রি ক্যালকুলেটর ও টুলস</h2>
            <a href="/study-abroad/tools" class="text-sm font-bold text-slate-700 hover:text-slate-900">সব টুল →</a>
        </div>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($tools as $slug => [$bn, $en, $about])
                <a href="/study-abroad/tools/{{ $slug }}" class="rounded-xl border border-slate-200 bg-white p-4 hover:border-slate-400">
                    <h3 class="font-bold text-slate-900">{{ $bn }}</h3>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $about }}</p>
                </a>
            @endforeach
        </div>
    </section>

    @include('seo.partials.study-disclaimer')
    @include('seo.partials.study-faq')
</div>
