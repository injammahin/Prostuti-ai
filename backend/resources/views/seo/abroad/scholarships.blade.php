@extends('seo.abroad.layout')
@section('content')
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
            @include('seo.partials.crumbs')
            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight text-balance md:text-5xl">{{ $heading ?? $t('Scholarships for international students') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $lead ?? $t('Seven government schemes, with who can apply and whether they are open. Apply on the official site yourself. You do not need an agent.') }}</p>
        </div>
    </section>
    <div class="mx-auto max-w-6xl space-y-5 px-4 pt-10">
        @isset($note)<p class="flex gap-3 rounded-[5px] border-l-4 border-abroad-blue bg-sky-50 p-5 leading-relaxed">@include('seo.abroad.icon', ['name' => 'calendar', 'class' => 'mt-0.5 size-5 text-abroad-blue'])<span>{{ $note }}</span></p>@endisset
        @foreach ($scholarships as $item)
            <article class="grid gap-6 rounded-[5px] border border-slate-200 p-6 md:grid-cols-[1fr_auto] md:p-8">
                <div>
                    <p class="flex items-center gap-2 text-sm font-semibold text-slate-600"><img src="/images/abroad/flags/{{ $item['country'] }}.svg" alt="" width="24" height="16" loading="lazy" class="h-4 w-6 rounded-[2px] object-cover">{{ $item['country_name'] }}@if ($item['funded'])<span class="rounded-[3px] bg-abroad-gold px-2 py-0.5 font-bold text-abroad-ink">{{ $t('Fully funded') }}</span>@endif</p>
                    <h2 class="mt-3 text-xl font-extrabold md:text-2xl">{{ $item['name'] }}</h2>
                    <dl class="mt-4 grid gap-x-8 gap-y-3 text-[15px] leading-relaxed sm:grid-cols-[110px_1fr]">
                        <dt class="font-bold">{{ $t('Level') }}</dt><dd class="text-slate-700">{{ $item['level'] }}</dd>
                        <dt class="font-bold">{{ $t('Covers') }}</dt><dd class="text-slate-700">{{ $item['covers'] }}</dd>
                        <dt class="font-bold">{{ $t('Who can apply') }}</dt><dd class="text-slate-700">{{ $item['who'] }}</dd>
                    </dl>
                </div>
                <div class="flex flex-col justify-between gap-5 md:w-56">
                    <p @class(['rounded-[5px] p-4 text-sm leading-relaxed font-semibold', 'bg-rose-50 text-rose-900' => $item['open'] === false, 'bg-sky-50 text-sky-900' => $item['open'] === null, 'bg-emerald-50 text-emerald-900' => $item['open'] === true])>{{ $item['status'] }}</p>
                    <a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="rounded-[5px] bg-abroad-blue px-5 py-3 text-center font-bold text-white hover:bg-abroad-ink">{{ $t('Official page') }}</a>
                </div>
            </article>
        @endforeach
        <p class="text-sm text-slate-500">{{ $t('Last checked :date', [':date' => $checked]) }}.</p>
        <section class="pt-10">
            <h2 class="text-2xl font-extrabold tracking-tight md:text-3xl">{{ $t('How to prepare while a scholarship is closed') }}</h2>
            <ol class="mt-6 grid gap-x-10 gap-y-6 leading-relaxed text-slate-700 md:grid-cols-2">
                <li><strong class="block text-abroad-ink">{{ $t('Read last year\'s guideline.') }}</strong> {{ $t('Most schemes keep the same rules, so you can see what you are missing a year early.') }}</li>
                <li><strong class="block text-abroad-ink">{{ $t('Get your English score now.') }}</strong> {{ $t('IELTS and PTE results are usually valid for two years, which covers the next round.') }}</li>
                <li><strong class="block text-abroad-ink">{{ $t('Ask for references early.') }}</strong> {{ $t('Give your referees your CV, the scheme\'s aims and at least a month.') }}</li>
                <li><strong class="block text-abroad-ink">{{ $t('Write about what you have done.') }}</strong> {{ $t('Panels read hundreds of essays about dreams. One clear example of something you led or fixed stands out.') }}</li>
            </ol>
        </section>
    </div>
    @isset($faq)@include('seo.abroad.faq')@endisset
@endsection
