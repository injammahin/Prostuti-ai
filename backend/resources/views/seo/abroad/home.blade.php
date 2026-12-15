@extends('seo.abroad.layout')
@section('content')
    <section class="relative isolate overflow-hidden bg-abroad-ink">
        <img src="/images/abroad/hero.webp" srcset="/images/abroad/hero-800.webp 800w, /images/abroad/hero.webp 1600w" sizes="100vw" alt="" width="1600" height="800" fetchpriority="high" class="absolute inset-0 -z-10 size-full object-cover opacity-45">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-abroad-ink via-abroad-ink/80 to-transparent"></div>
        <div class="mx-auto max-w-6xl px-4 py-16 md:py-28">
            <h1 class="max-w-2xl text-4xl leading-[1.08] font-extrabold tracking-tight text-balance text-white md:text-6xl">{{ $t('Study abroad with facts, not sales talk') }}</h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-200">{{ $t('Visa costs, proof of funds, work rights and scholarships in :count countries. Every figure links to the government page it came from.', [':count' => $n($countries->count())]) }}</p>
            <div class="relative mt-8 max-w-xl">
                <label for="abroad-search" class="sr-only">{{ $t('Search countries, universities and scholarships') }}</label>
                <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-slate-500">@include('seo.abroad.icon', ['name' => 'search'])</span>
                <input id="abroad-search" type="search" autocomplete="off" data-search="{{ json_encode($search, JSON_UNESCAPED_UNICODE) }}" placeholder="{{ $t('Try Canada, Oxford or Chevening') }}" class="h-14 w-full rounded-[5px] border-0 bg-white pr-4 pl-12 text-base text-abroad-ink shadow-2xl outline-none placeholder:text-slate-500 focus:ring-4 focus:ring-abroad-teal">
                <ul data-search-results hidden class="absolute inset-x-0 top-full z-20 mt-2 max-h-80 overflow-auto rounded-[5px] bg-white p-1.5 shadow-2xl"></ul>
            </div>
            <ul class="mt-7 flex flex-wrap gap-2">
                @foreach ($countries as $country)
                    <li><a href="{{ $country['url'] }}" class="flex items-center gap-2 rounded-[5px] bg-white/10 px-3 py-2 text-sm font-semibold text-white ring-1 ring-white/25 backdrop-blur hover:bg-white hover:text-abroad-ink"><img src="/images/abroad/flags/{{ $country['slug'] }}.svg" alt="" width="21" height="14" class="h-3.5 w-[21px] rounded-[2px] object-cover">{{ $country['name'] }}</a></li>
                @endforeach
            </ul>
        </div>
    </section>

    <dl class="mx-auto grid max-w-6xl grid-cols-2 border-b border-slate-200 px-4 md:grid-cols-4">
        @foreach ($stats as [$number, $label])
            <div class="flex items-baseline gap-2.5 py-6"><dd class="order-first text-3xl font-extrabold tabular-nums text-abroad-blue">{{ $n($number) }}</dd><dt class="text-sm font-medium text-slate-600">{{ $t($label) }}</dt></div>
        @endforeach
    </dl>

    <section id="countries" class="mx-auto max-w-6xl scroll-mt-20 px-4 pt-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-3xl font-extrabold tracking-tight md:text-4xl">{{ $t('Where do you want to study?') }}</h2>
            <a href="{{ $link('compare') }}" class="inline-flex items-center gap-2 font-bold text-abroad-blue hover:underline">{{ $t('Compare all countries') }} @include('seo.abroad.icon', ['name' => 'arrow', 'class' => 'size-4'])</a>
        </div>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($countries as $country)
                @include('seo.abroad.pass', ['country' => $country])
            @endforeach
        </div>
    </section>

    <section class="mt-20 bg-slate-50 py-16">
        <div class="mx-auto max-w-6xl px-4">
            <h2 class="text-3xl font-extrabold tracking-tight md:text-4xl">{{ $t('Your 12 months, from idea to flight') }}</h2>
            <p class="mt-3 max-w-2xl text-slate-600">{{ $t('Most students start too late. Count back from the month your course begins.') }}</p>
            <ol class="mt-10 grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($roadmap as [$months, $title, $text])
                    <li class="relative border-l-2 border-dashed border-abroad-blue/40 pb-9 pl-7">
                        <span class="absolute top-0.5 -left-[9px] size-4 rounded-full border-4 border-slate-50 bg-abroad-blue ring-2 ring-abroad-blue"></span>
                        <p class="text-sm font-bold text-abroad-blue">{{ $t($months === 1 ? ':months month before' : ':months months before', [':months' => $n($months)]) }}</p>
                        <h3 class="mt-1 text-lg font-bold">{{ $title }}</h3>
                        <p class="mt-1.5 text-[15px] leading-relaxed text-slate-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
            <a href="{{ $link('tools/timeline-planner') }}" class="inline-flex items-center gap-2 rounded-[5px] bg-abroad-blue px-5 py-3 font-bold text-white hover:bg-abroad-ink">{{ $t('Get my plan with real dates') }} @include('seo.abroad.icon', ['name' => 'arrow', 'class' => 'size-4'])</a>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pt-16">
        <h2 class="text-3xl font-extrabold tracking-tight md:text-4xl">{{ $t('Work out your own numbers') }}</h2>
        @include('seo.abroad.tool-grid')
    </section>

    <section class="mx-auto mt-16 grid max-w-6xl gap-6 px-4 md:grid-cols-2">
        <a href="{{ $link('scholarships') }}" class="group rounded-[5px] bg-abroad-gold p-8 text-abroad-ink">@include('seo.abroad.icon', ['name' => 'award', 'class' => 'size-8'])<h2 class="mt-5 text-2xl font-extrabold">{{ $t('Government scholarships') }}</h2><p class="mt-2 leading-relaxed">{{ $t('See who can apply, what each one pays for and whether it is open now.') }}</p><span class="mt-5 inline-block font-bold underline underline-offset-4 group-hover:no-underline">{{ $t('See scholarships') }}</span></a>
        <a href="{{ $link('tests') }}" class="group rounded-[5px] bg-abroad-ink p-8 text-white">@include('seo.abroad.icon', ['name' => 'file', 'class' => 'size-8'])<h2 class="mt-5 text-2xl font-extrabold">{{ $t('IELTS, PTE, Duolingo or GRE?') }}</h2><p class="mt-2 leading-relaxed text-slate-300">{{ $t('Compare scores, length, validity and fees before you pay for a test.') }}</p><span class="mt-5 inline-block font-bold underline underline-offset-4 group-hover:no-underline">{{ $t('Compare tests') }}</span></a>
    </section>

    @if (! empty($guides) && $guides->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 pt-16">
            <div class="flex flex-wrap items-end justify-between gap-4"><h2 class="text-3xl font-extrabold tracking-tight md:text-4xl">Guides worth your time</h2><a href="{{ $link('guides') }}" class="inline-flex items-center gap-2 font-bold text-abroad-blue hover:underline">All guides @include('seo.abroad.icon', ['name' => 'arrow', 'class' => 'size-4'])</a></div>
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($guides as $guide)@include('seo.abroad.guide-card')@endforeach</div>
        </section>
    @endif

    @include('seo.abroad.faq')
@endsection
