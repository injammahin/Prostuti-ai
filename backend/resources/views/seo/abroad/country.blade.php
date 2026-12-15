@extends('seo.abroad.layout')
@php
    $host = fn (string $url): string => preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST));
    $sections = ['glance' => 'At a glance', 'costs' => 'Costs and key facts', 'documents' => 'Document checklist', 'visa' => 'How to apply', 'universities' => 'Universities', 'work' => 'Work while you study', 'after' => 'After graduation', 'mistakes' => 'Mistakes to avoid', 'sources' => 'Official sources', 'faq' => 'Questions'];
    $max = collect($country['bars'])->max(1);
    $h2 = 'scroll-mt-24 text-2xl font-extrabold tracking-tight md:text-3xl';
@endphp
@section('content')
    <section class="relative isolate flex min-h-[400px] items-end overflow-hidden bg-abroad-ink md:min-h-[480px]">
        <img src="/images/abroad/{{ $country['slug'] }}.webp" srcset="/images/abroad/{{ $country['slug'] }}-800.webp 800w, /images/abroad/{{ $country['slug'] }}.webp 1600w" sizes="100vw" alt="{{ $country['photo'][0] }}" width="1600" height="800" fetchpriority="high" class="absolute inset-0 -z-10 size-full object-cover">
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-abroad-ink via-abroad-ink/45 to-transparent"></div>
        <div class="mx-auto w-full max-w-6xl px-4 pt-32 pb-10 text-white [&_a]:text-white [&_nav]:text-slate-200">
            @include('seo.partials.crumbs')
            <div class="flex flex-wrap items-center gap-4"><img src="/images/abroad/flags/{{ $country['slug'] }}.svg" alt="{{ $t('Flag of :name', [':name' => $country['name']]) }}" width="66" height="44" class="h-9 w-[54px] rounded-[4px] object-cover md:h-11 md:w-[66px]"><h1 class="text-4xl font-extrabold tracking-tight md:text-6xl">{{ $t('Study in :in', [':in' => $country['in']]) }}</h1></div>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-100">{{ $country['tagline'] }}</p>
            <p class="mt-5 inline-flex items-center gap-2 rounded-[5px] bg-abroad-teal px-3 py-1.5 text-sm font-bold text-abroad-ink">@include('seo.abroad.icon', ['name' => 'shield', 'class' => 'size-4']){{ $t('Last checked :date', [':date' => $checked]) }}</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-6xl gap-x-12 px-4 lg:grid-cols-[220px_minmax(0,1fr)]">
        <aside class="lg:pt-12">
            <nav class="sticky top-24 hidden text-sm lg:block" aria-label="{{ $t('On this page') }}"><ul class="border-l-2 border-slate-200">@foreach ($sections as $id => $label)<li><a href="#{{ $id }}" class="-ml-0.5 block border-l-2 border-transparent py-1.5 pl-4 font-medium text-slate-600 hover:border-abroad-blue hover:text-abroad-blue">{{ $t($label) }}</a></li>@endforeach</ul></nav>
            <details class="mt-6 rounded-[5px] border border-slate-200 lg:hidden"><summary class="cursor-pointer px-4 py-3 font-bold">{{ $t('On this page') }}</summary><ul class="border-t border-slate-200 p-2 text-sm">@foreach ($sections as $id => $label)<li><a href="#{{ $id }}" class="block rounded-[5px] px-3 py-2 hover:bg-slate-100">{{ $t($label) }}</a></li>@endforeach</ul></details>
        </aside>

        <div class="min-w-0 space-y-14 pt-10 lg:pt-12">
            <section id="glance" class="scroll-mt-24">
                <h2 class="sr-only">{{ $t('At a glance') }}</h2>
                <p class="text-lg leading-relaxed text-slate-700">{{ $country['intro'] }}</p>
                <dl class="mt-8 grid overflow-hidden rounded-[5px] border border-slate-200 sm:grid-cols-2">
                    @foreach ([['card', 'Money to show', $country['quick']['funds']], ['file', 'Visa or processing fee', $country['quick']['fee']], ['briefcase', 'Work during term', $country['quick']['work']], ['cap', 'After graduation', $country['quick']['after']], ['calendar', 'Main intake', $country['intakes'][0]], ['award', 'Scholarships listed', $scholarships->pluck('name')->join(', ') ?: $t('Ask your university')]] as [$icon, $label, $value])
                        <div class="-mr-px -mb-px flex gap-4 border-r border-b border-slate-200 p-5"><span class="grid size-10 shrink-0 place-items-center rounded-[5px] bg-abroad-blue/10 text-abroad-blue">@include('seo.abroad.icon', ['name' => $icon])</span><div><dt class="text-sm text-slate-500">{{ $t($label) }}</dt><dd class="mt-0.5 leading-snug font-bold">{{ $value }}</dd></div></div>
                    @endforeach
                </dl>
            </section>

            @isset($topics)
                <nav aria-label="বিস্তারিত গাইড">@include('seo.partials.study-topics')</nav>
            @endisset

            <div data-ad></div>

            <section>
                <h2 id="costs" class="{{ $h2 }}">{{ $t('Costs and key facts') }}</h2>
                <table class="mt-6 w-full text-left text-[15px]">
                    <tbody class="divide-y divide-slate-200 border-y border-slate-200">
                        @foreach ($country['facts'] as [$label, $value, $source])
                            <tr class="align-top max-sm:block max-sm:py-4"><th scope="row" class="w-2/5 py-4 pr-6 font-bold max-sm:block max-sm:w-full max-sm:py-0">{{ $label }}</th><td class="py-4 leading-relaxed text-slate-700 max-sm:block max-sm:py-1">{{ $value }}<a href="{{ $source }}" target="_blank" rel="noopener nofollow" class="mt-1 block text-sm font-semibold text-abroad-blue hover:underline">{{ $t('Source:') }} {{ $host($source) }}</a></td></tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($country['bars'])
                    <figure class="mt-8 rounded-[5px] bg-slate-50 p-6">
                        <figcaption class="font-bold">{{ $t('Official amounts in :currency', [':currency' => $country['calc']['currency']]) }}</figcaption>
                        <ul class="mt-5 space-y-4 text-sm">
                            @foreach ($country['bars'] as [$label, $amount])
                                <li><span class="flex justify-between gap-4"><span class="text-slate-600">{{ $t($label) }}</span><span class="font-bold tabular-nums">{{ number_format($amount) }}</span></span><span class="mt-1.5 block h-2.5 rounded-[3px] bg-slate-200"><span class="block h-full rounded-[3px] bg-abroad-blue" style="width: {{ max(1.5, round($amount / $max * 100, 1)) }}%"></span></span></li>
                            @endforeach
                        </ul>
                    </figure>
                @endif
                <p class="mt-6 flex gap-3 rounded-[5px] border-l-4 border-emerald-500 bg-emerald-50 p-4 text-[15px] leading-relaxed text-emerald-950">@include('seo.abroad.icon', ['name' => 'calculator', 'class' => 'mt-0.5 size-5'])<span><strong>{{ $t('Tuition is not included here') }}</strong> {{ $t('because every university sets its own. Put the figure from your offer into the') }} <a href="{{ $link('tools/cost-calculator') }}" class="font-bold underline">{{ $t('cost calculator') }}</a> {{ $t('to see your real total.') }}</span></p>
            </section>

            <section data-checklist="{{ $country['slug'] }}">
                <div class="flex flex-wrap items-end justify-between gap-3"><h2 id="documents" class="{{ $h2 }}">{{ $t('Document checklist') }}</h2><p class="text-sm font-bold text-abroad-blue" data-progress aria-live="polite"></p></div>
                <ul class="mt-6 divide-y divide-slate-200 rounded-[5px] border border-slate-200">
                    @foreach ($country['requirements'] as $item)
                        <li><label class="flex cursor-pointer items-start gap-3.5 p-4 leading-relaxed hover:bg-slate-50"><input type="checkbox" value="{{ $loop->index }}" class="mt-1 size-5 shrink-0 accent-abroad-blue"><span>{{ $item }}</span></label></li>
                    @endforeach
                </ul>
                <p class="mt-3 text-sm text-slate-500">{{ $t('Your ticks stay in this browser. Your visa office may ask for more, so check its own list too.') }}</p>
            </section>

            <section>
                <h2 id="visa" class="{{ $h2 }}">{{ $t('How to apply, step by step') }}</h2>
                <ol class="mt-8">
                    @foreach ($country['steps'] as $step)
                        <li class="relative flex gap-5 pb-8 last:pb-0"><span class="relative z-10 grid size-10 shrink-0 place-items-center rounded-[5px] bg-abroad-ink font-bold text-white">{{ $n($loop->iteration) }}</span>@unless ($loop->last)<span class="absolute top-10 bottom-0 left-[19px] w-0.5 bg-slate-200"></span>@endunless<p class="pt-2 leading-relaxed">{{ $step }}</p></li>
                    @endforeach
                </ol>
                <h3 class="mt-10 text-lg font-bold">{{ $t('Intakes') }}</h3>
                <ul class="mt-3 flex flex-wrap gap-2 text-[15px]">@foreach ($country['intakes'] as $intake)<li class="rounded-[5px] bg-slate-100 px-3.5 py-2 font-medium">{{ $intake }}</li>@endforeach</ul>
            </section>

            <section>
                <h2 id="universities" class="{{ $h2 }}">{{ $t('Universities to look at') }}</h2>
                <p class="mt-3 text-slate-600">{{ $t('Well-known names to start from, not a ranking. Check that any school is recognised before you pay it.') }}</p>
                <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                    @foreach ($country['universities'] as $university)
                        <li class="flex items-center gap-3.5 rounded-[5px] border border-slate-200 p-4 font-semibold"><span class="text-abroad-blue">@include('seo.abroad.icon', ['name' => 'cap'])</span>{{ $university }}</li>
                    @endforeach
                </ul>
                <a href="{{ $country['search'][1] }}" target="_blank" rel="noopener" class="mt-5 inline-flex items-center gap-2 rounded-[5px] border-2 border-abroad-blue px-5 py-2.5 font-bold text-abroad-blue hover:bg-abroad-blue hover:text-white">{{ $t('Search the official list') }} @include('seo.abroad.icon', ['name' => 'arrow', 'class' => 'size-4'])</a>
            </section>

            <section>
                <h2 id="work" class="{{ $h2 }}">{{ $t('Work while you study') }}</h2>
                <p class="mt-4 leading-relaxed text-slate-700">{{ $country['work'] }}</p>
                <p class="mt-5 flex gap-3 rounded-[5px] border-l-4 border-amber-500 bg-amber-50 p-4 text-[15px] leading-relaxed text-amber-950">@include('seo.abroad.icon', ['name' => 'alert', 'class' => 'mt-0.5 size-5'])<span><strong>{{ $t('Working over your limit can cost you your visa.') }}</strong> {{ $t('Do not plan to pay tuition from a part-time job.') }}</span></p>
            </section>

            <section>
                <h2 id="after" class="{{ $h2 }}">{{ $t('After graduation') }}</h2>
                <p class="mt-4 leading-relaxed text-slate-700">{{ $country['after'] }}</p>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    @foreach ($country['pr'] as [$name, $text, $source])
                        <div class="rounded-[5px] bg-abroad-ink p-6 text-white"><h3 class="font-bold">{{ $name }}</h3><p class="mt-2 text-[15px] leading-relaxed text-slate-300">{{ $text }}</p><a href="{{ $source }}" target="_blank" rel="noopener nofollow" class="mt-4 inline-block text-sm font-semibold text-abroad-teal hover:underline">{{ $host($source) }}</a></div>
                    @endforeach
                </div>
            </section>

            <section>
                <h2 id="mistakes" class="{{ $h2 }}">{{ $t('Mistakes to avoid') }}</h2>
                <ul class="mt-5 space-y-3">@foreach ($country['mistakes'] as $mistake)<li class="flex gap-3 leading-relaxed"><span class="mt-0.5 text-rose-600">@include('seo.abroad.icon', ['name' => 'alert'])</span>{{ $mistake }}</li>@endforeach</ul>
            </section>

            <section class="rounded-[5px] border-l-4 border-abroad-blue bg-sky-50 p-6">
                <h2 id="sources" class="scroll-mt-24 text-xl font-extrabold">{{ $t('Official sources') }}</h2>
                <ul class="mt-4 space-y-2.5">@foreach ($country['links'] as [$label, $url])<li><a href="{{ $url }}" target="_blank" rel="noopener" class="font-semibold text-abroad-blue underline underline-offset-4">{{ $label }}</a> <span class="text-sm text-slate-500">{{ $host($url) }}</span></li>@endforeach</ul>
                <p class="mt-5 text-sm text-slate-600">{{ $t('We last checked these pages on :date.', [':date' => $checked]) }} {{ $t('Photo:') }} {{ $country['photo'][0] }} © {{ $country['photo'][1] }}, <a href="{{ $country['photo'][3] }}" target="_blank" rel="noopener nofollow" class="underline">{{ $country['photo'][2] }}</a>.</p>
            </section>
        </div>
    </div>

    <div data-ad></div>
    @include('seo.abroad.faq')

    <section class="mx-auto max-w-6xl px-4 pt-16">
        <h2 class="text-2xl font-extrabold tracking-tight md:text-3xl">{{ $t('Compare with another country') }}</h2>
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">@foreach ($others as $other)@include('seo.abroad.pass', ['country' => $other])@endforeach</div>
    </section>
@endsection
