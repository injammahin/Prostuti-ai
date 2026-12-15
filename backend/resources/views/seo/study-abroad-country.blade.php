@php
    $faq = $country['faq'];
    $source = fn (string $url): string => parse_url($url, PHP_URL_HOST);
    $sections = ['overview' => 'এক নজরে', 'facts' => 'খরচ ও মূল তথ্য', 'requirements' => 'প্রয়োজনীয় যোগ্যতা ও কাগজ', 'process' => 'ভিসা আবেদনের ধাপ', 'intakes' => 'ইনটেক', 'universities' => 'জনপ্রিয় বিশ্ববিদ্যালয়', 'after' => 'পড়া শেষে', 'mistakes' => 'সাধারণ ভুল', 'sources' => 'অফিসিয়াল সূত্র', 'faq' => 'FAQ'];
@endphp
<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    <header id="overview" class="rounded-3xl border border-slate-200 bg-white px-6 py-10 md:px-12 md:py-12">
        <p class="flex items-center gap-2 text-xs font-semibold tracking-[.2em] text-slate-500 uppercase"><span class="text-2xl tracking-normal" aria-hidden="true"><img src="/images/abroad/flags/{{ $country['slug'] }}.svg" alt="" width="36" height="24" loading="lazy" class="h-6 w-9 rounded-[3px] object-cover ring-1 ring-slate-200"></span> Study in {{ $country['name_en'] }} from Bangladesh</p>
        <h1 class="mt-4 text-[2rem] leading-tight font-extrabold text-slate-900 md:text-[2.8rem]">{{ $country['in_bn'] }} উচ্চশিক্ষা: খরচ, ভিসা ও কাজের সুযোগ</h1>
        <p class="mt-4 max-w-2xl text-base leading-relaxed text-slate-600 md:text-lg">{{ $country['tagline'] }}</p>
        <div class="mt-6 flex flex-wrap gap-3 text-sm">
            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-800 ring-1 ring-emerald-200"><span class="size-1.5 rounded-full bg-emerald-500"></span>সর্বশেষ যাচাই: {{ $checked }}</span>
            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1.5 font-semibold text-slate-700">সব তথ্য অফিসিয়াল সূত্রসহ</span>
        </div>
    </header>

    <nav class="sticky top-16 z-10 -mx-4 mt-6 overflow-x-auto bg-white/85 px-4 py-3 backdrop-blur" aria-label="এই পাতায়">
        <ul class="flex gap-2 text-sm whitespace-nowrap">
            @foreach ($sections as $id => $label)
                <li><a href="#{{ $id }}" class="rounded-full border border-slate-200 px-3 py-1.5 font-semibold text-slate-700 hover:border-slate-400 hover:text-slate-900">{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>

    <section class="mt-6" aria-label="বিস্তারিত গাইড">
        @include('seo.partials.study-topics')
    </section>

    <section id="facts" class="mt-8 scroll-mt-32">
        <h2 class="text-xl font-extrabold text-slate-900 md:text-2xl">খরচ ও মূল তথ্য</h2>
        <p class="mt-2 text-sm text-slate-500">টাকার হিসাব বিনিময় হারের ওপর নির্ভর করে, তাই অঙ্ক মূল মুদ্রায় দেওয়া হলো।</p>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            @foreach ($country['facts'] as $fact)
                <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-slate-500">{{ $fact['label'] }}</h3>
                    <p class="mt-2 text-base leading-relaxed font-bold text-slate-900">{{ $fact['value'] }}</p>
                    <a href="{{ $fact['source'] }}" target="_blank" rel="noopener nofollow" class="mt-auto pt-4 text-xs font-semibold text-slate-500 underline decoration-slate-300 underline-offset-4 hover:text-slate-900">সূত্র: {{ $source($fact['source']) }} ↗</a>
                </div>
            @endforeach
        </div>
    </section>

    <div class="mt-12 grid gap-8 md:grid-cols-2">
        <section id="requirements" class="scroll-mt-32">
            <h2 class="text-xl font-extrabold text-slate-900">প্রয়োজনীয় যোগ্যতা ও কাগজ</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($country['requirements'] as $item)
                    <li class="flex gap-3 text-sm leading-relaxed text-slate-700"><span class="mt-1 grid size-5 shrink-0 place-items-center rounded-full bg-slate-900 text-[10px] text-white">✓</span>{{ $item }}</li>
                @endforeach
            </ul>
        </section>
        <section id="process" class="scroll-mt-32">
            <h2 class="text-xl font-extrabold text-slate-900">ভিসা আবেদনের ধাপ</h2>
            <ol class="mt-4 space-y-3">
                @foreach ($country['steps'] as $step)
                    <li class="flex gap-3 text-sm leading-relaxed text-slate-700"><span class="grid size-6 shrink-0 place-items-center rounded-full border border-slate-300 text-xs font-bold text-slate-900">{{ \App\Services\Bangla::digits((string) $loop->iteration) }}</span>{{ $step }}</li>
                @endforeach
            </ol>
        </section>
    </div>

    <div class="mt-12 grid gap-8 md:grid-cols-2">
        <section id="intakes" class="scroll-mt-32 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-extrabold text-slate-900">ইনটেক (ভর্তির সময়)</h2>
            <ul class="mt-4 space-y-2 text-sm text-slate-700">
                @foreach ($country['intakes'] as $intake)
                    <li class="flex gap-2"><span class="text-slate-400">—</span>{{ $intake }}</li>
                @endforeach
            </ul>
            <p class="mt-4 text-xs text-slate-500">আবেদনের শেষ তারিখ বিশ্ববিদ্যালয়ভেদে আলাদা; সাধারণত ইনটেকের ৬–১০ মাস আগে প্রস্তুতি শুরু করুন।</p>
        </section>
        <section id="universities" class="scroll-mt-32 rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="text-xl font-extrabold text-slate-900">জনপ্রিয় বিশ্ববিদ্যালয়</h2>
            <ul class="mt-4 flex flex-wrap gap-2 text-sm">
                @foreach ($country['universities'] as $university)
                    <li class="rounded-lg bg-slate-100 px-3 py-1.5 font-medium text-slate-800">{{ $university }}</li>
                @endforeach
            </ul>
            <p class="mt-4 text-xs text-slate-500">তালিকাটি বাংলাদেশি শিক্ষার্থীদের মধ্যে পরিচিত কয়েকটি নাম; র‍্যাংকিং নয়।</p>
        </section>
    </div>

    <section id="after" class="mt-12 scroll-mt-32 rounded-2xl bg-slate-900 p-6 text-white md:p-8">
        <h2 class="text-xl font-extrabold">পড়া শেষে কাজের সুযোগ</h2>
        <p class="mt-3 max-w-3xl leading-relaxed text-slate-200">{{ $country['work_after'] }}</p>
        <a href="{{ $country['work_after_source'] }}" target="_blank" rel="noopener nofollow" class="mt-4 inline-block text-xs font-semibold text-slate-300 underline decoration-slate-500 underline-offset-4 hover:text-white">সূত্র: {{ $source($country['work_after_source']) }} ↗</a>
    </section>

    <section id="mistakes" class="mt-12 scroll-mt-32">
        <h2 class="text-xl font-extrabold text-slate-900">যে ভুলগুলো ভিসা প্রত্যাখ্যানের কারণ হয়</h2>
        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($country['mistakes'] as $mistake)
                <li class="flex gap-3 rounded-xl border border-rose-100 bg-rose-50/50 p-4 text-sm leading-relaxed text-slate-800"><span class="text-rose-500" aria-hidden="true">✕</span>{{ $mistake }}</li>
            @endforeach
        </ul>
    </section>

    <section id="sources" class="mt-12 scroll-mt-32">
        <h2 class="text-xl font-extrabold text-slate-900">অফিসিয়াল সূত্র ও লিংক</h2>
        <ul class="mt-4 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
            @foreach ($country['links'] as [$label, $url])
                <li><a href="{{ $url }}" target="_blank" rel="noopener" class="flex items-center justify-between gap-4 p-4 text-sm font-semibold text-slate-800 hover:bg-slate-50"><span>{{ $label }}</span><span class="truncate text-xs font-medium text-slate-400">{{ $source($url) }} ↗</span></a></li>
            @endforeach
        </ul>
        <p class="mt-4 text-xs leading-relaxed text-slate-500">এই গাইড তথ্যের জন্য, আইনি বা ইমিগ্রেশন পরামর্শ নয়। নিয়ম ও ফি যেকোনো সময় বদলাতে পারে — আবেদনের আগে অফিসিয়াল সূত্রে মিলিয়ে নিন। তথ্য প্রতি ৩ মাসে পুনর্যাচাই করা হয়।</p>
    </section>

    <div id="faq" class="scroll-mt-32">@include('seo.partials.study-faq')</div>

    <section class="mt-12">
        <h2 class="text-lg font-extrabold text-slate-900">অন্য দেশের গাইড</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            @foreach ($others as $other)
                <a href="/study-abroad/{{ $other['slug'] }}" class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 text-sm font-bold text-slate-800 hover:border-slate-400"><span class="text-xl" aria-hidden="true"><img src="/images/abroad/flags/{{ $other['slug'] }}.svg" alt="" width="36" height="24" loading="lazy" class="h-6 w-9 rounded-[3px] object-cover ring-1 ring-slate-200"></span>{{ $other['in_bn'] }} উচ্চশিক্ষা</a>
            @endforeach
        </div>
    </section>
</div>
