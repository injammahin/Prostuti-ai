@php use App\Services\Bangla; @endphp
<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    <section class="hero rounded-3xl px-6 py-9 md:px-10 md:py-12">
        <img src="/images/bangladesh-map.svg" alt="বাংলাদেশের মানচিত্র: ৮ বিভাগ ও ৬৪ জেলা" width="600" height="850" fetchpriority="high" class="pointer-events-none absolute -right-10 -bottom-24 -z-10 w-[22rem] opacity-60 md:top-1/2 md:right-6 md:bottom-auto md:w-[26rem] md:-translate-y-1/2 md:opacity-100">
        <div class="pointer-events-none absolute top-1/2 right-24 -z-20 size-96 -translate-y-1/2 rounded-full bg-sky-300/20 blur-3xl" aria-hidden="true"></div>
        <p class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-bold">সাধারণ জ্ঞান · বাংলাদেশ বিষয়াবলি</p>
        <h1 class="mt-4 text-[1.9rem] leading-tight font-extrabold md:text-[2.7rem]">বাংলাদেশের ৬৪ জেলার তথ্য</h1>
        <p class="mt-1 text-lg font-semibold text-white/85" lang="en">64 districts of Bangladesh: history, places &amp; upazilas</p>
        <p class="mt-4 max-w-2xl leading-relaxed text-white/90">প্রতিটি জেলার সংক্ষিপ্ত ইতিহাস, দর্শনীয় স্থান, উপজেলার তালিকা ও চাকরি পরীক্ষায় আসা গুরুত্বপূর্ণ তথ্য। বিসিএস, ব্যাংক ও প্রাথমিকের সাধারণ জ্ঞান প্রস্তুতির জন্য।</p>
        <ul class="mt-6 grid max-w-lg grid-cols-3 gap-3 text-center">
            @foreach ([['৮', 'বিভাগ'], ['৬৪', 'জেলা'], [Bangla::digits($upazilas), 'উপজেলা']] as [$value, $label])
                <li class="rounded-[5px] border border-white/25 bg-white/15 px-3 py-3 shadow-[inset_0_1px_0_rgba(255,255,255,.35)] backdrop-blur"><strong class="block text-2xl font-extrabold">{{ $value }}</strong><span class="text-sm text-white/85">{{ $label }}</span></li>
            @endforeach
        </ul>
    </section>

    <nav class="no-print mt-6 flex flex-wrap gap-2" aria-label="বিভাগ">
        @foreach ($divisions as $division)
            <a href="#{{ $division['slug'] }}" class="rounded-full border bg-card px-3.5 py-1.5 text-sm font-semibold transition hover:border-primary/40 hover:text-primary">{{ $division['name_bn'] }} ({{ Bangla::digits($division['districts']->count()) }})</a>
        @endforeach
    </nav>

    @foreach ($divisions as $division)
        <section id="{{ $division['slug'] }}" class="mt-10 scroll-mt-24">
            <div class="flex items-baseline justify-between gap-2 border-b pb-2">
                <h2 class="text-xl font-extrabold md:text-2xl">{{ $division['name_bn'] }} বিভাগ <span class="text-base font-semibold text-muted-foreground" lang="en">{{ $division['name'] }}</span></h2>
                <span class="text-sm text-muted-foreground">{{ Bangla::digits($division['districts']->count()) }}টি জেলা</span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($division['districts'] as $district)
                    @php $thumb = \App\Services\ReferencePages::media()[$district['slug']]['hero']['thumb'] ?? null; @endphp
                    <a href="/districts/{{ $district['slug'] }}" class="group relative isolate block aspect-[4/3] overflow-hidden rounded-[5px] border border-white/60 bg-gradient-to-br from-[#1d6fb8] to-[#0b1f3a] shadow-[0_1px_0_rgba(255,255,255,.6)_inset,0_14px_28px_-14px_rgba(11,31,58,.55),0_3px_0_rgba(11,31,58,.18)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_1px_0_rgba(255,255,255,.6)_inset,0_22px_36px_-14px_rgba(11,31,58,.6),0_4px_0_rgba(11,31,58,.22)] active:translate-y-0">
                        @if ($thumb)
                            <img src="{{ $thumb }}" alt="{{ $district['name_bn'] }} জেলা" width="500" height="300" loading="lazy" decoding="async" class="absolute inset-0 -z-10 size-full object-cover transition duration-700 group-hover:scale-110">
                        @endif
                        <span class="absolute inset-0 -z-10 bg-gradient-to-t from-black/55 via-black/5 to-transparent" aria-hidden="true"></span>
                        <span class="absolute top-2 right-2 rounded-[5px] border border-white/40 bg-black/35 px-2 py-0.5 text-[11px] font-bold text-white shadow-[inset_0_1px_0_rgba(255,255,255,.5)] backdrop-blur-md">{{ Bangla::digits(count($district['upazilas'])) }}টি উপজেলা</span>
                        <span class="absolute inset-x-2 bottom-2 rounded-[5px] border border-white/45 bg-white/20 px-3 py-2 text-white shadow-[inset_0_1px_0_rgba(255,255,255,.55),0_8px_18px_-10px_rgba(0,0,0,.6)] backdrop-blur-md">
                            <span class="flex items-center justify-between gap-2">
                                <span class="block text-lg leading-tight font-extrabold drop-shadow">{{ $district['name_bn'] }}</span>
                                <span class="grid size-6 shrink-0 place-items-center rounded-[5px] bg-white/90 text-xs font-bold text-[#0b1f3a] transition group-hover:translate-x-0.5" aria-hidden="true">→</span>
                            </span>
                            <span class="block truncate text-xs text-white/85" lang="en">{{ $district['name'] }}@if ($district['known_as']) · <span lang="bn">{{ $district['known_as'] }}</span>@endif</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    @include('seo.partials.signin', ['topic' => 'বিসিএস সাধারণ জ্ঞান', 'class' => 'mt-10'])
    @include('seo.partials.faq')
    <p class="mt-8 text-xs text-muted-foreground">মানচিত্র: বিভাগের সীমানা <a href="https://www.geoboundaries.org" target="_blank" rel="noopener" class="underline">geoBoundaries</a> (CC BY 4.0) থেকে। জেলার ছবি উইকিমিডিয়া কমন্স থেকে, আলোকচিত্রীদের নাম প্রতিটি জেলার পাতায় দেওয়া আছে।</p>
    @include('seo.partials.more-tools', ['current' => '/districts'])
</div>
