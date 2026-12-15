@extends('seo.abroad.layout')
@section('content')
    <article>
        <header class="bg-abroad-ink text-white">
            <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 md:py-14 lg:grid-cols-[1.1fr_1fr] lg:gap-12 [&_nav]:text-slate-300">
                <div>
                    @include('seo.partials.crumbs', ['crumbs' => array_slice($crumbs, 0, -1) + [$guide['topic'] => '']])
                    <h1 class="text-3xl leading-[1.12] font-extrabold tracking-tight text-balance md:text-5xl">{{ $guide['title'] }}</h1>
                    <p class="mt-5 text-lg leading-relaxed text-slate-200">{{ $guide['description'] }}</p>
                    <p class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-300"><span class="inline-flex items-center gap-1.5">@include('seo.abroad.icon', ['name' => 'clock', 'class' => 'size-4']){{ $guide['minutes'] }} min read</span><span class="inline-flex items-center gap-1.5">@include('seo.abroad.icon', ['name' => 'calendar', 'class' => 'size-4'])<time datetime="{{ $guide['updated'] }}">Updated {{ \Illuminate\Support\Carbon::parse($guide['updated'])->format('j F Y') }}</time></span></p>
                </div>
                <figure><img src="{{ $guide['image'] }}" srcset="{{ $guide['card'] }} 640w, {{ $guide['image'] }} 1280w" sizes="(min-width: 1024px) 540px, 92vw" alt="{{ $guide['image_alt'] ?? $guide['title'] }}" width="1280" height="800" fetchpriority="high" class="aspect-[8/5] w-full rounded-[5px] object-cover">
                    @if ($guide['credit'])<figcaption class="mt-2 text-xs text-slate-400">Photo: {{ $guide['credit'][0] }}, <a href="{{ $guide['credit'][2] }}" target="_blank" rel="noopener nofollow" class="underline">{{ $guide['credit'][1] }}</a></figcaption>@endif
                </figure>
            </div>
        </header>

        <div class="mx-auto grid max-w-6xl gap-x-14 px-4 pt-10 lg:grid-cols-[250px_minmax(0,1fr)] lg:pt-14">
            <aside>
                <nav class="sticky top-24 hidden text-sm lg:block" aria-label="In this guide"><p class="mb-3 font-bold">In this guide</p><ul class="border-l-2 border-slate-200">@foreach ($guide['sections'] as $id => $label)<li><a href="#{{ $id }}" class="-ml-0.5 block border-l-2 border-transparent py-1.5 pl-4 leading-snug text-slate-600 hover:border-abroad-blue hover:text-abroad-blue">{{ $label }}</a></li>@endforeach</ul></nav>
                <details class="mb-8 rounded-[5px] border border-slate-200 lg:hidden"><summary class="cursor-pointer px-4 py-3 font-bold">In this guide</summary><ul class="border-t border-slate-200 p-2 text-sm">@foreach ($guide['sections'] as $id => $label)<li><a href="#{{ $id }}" class="block rounded-[5px] px-3 py-2 hover:bg-slate-100">{{ $label }}</a></li>@endforeach</ul></details>
            </aside>
            <div class="abroad-prose min-w-0">{!! $guide['html'] !!}</div>
        </div>
    </article>

    <div data-ad></div>
    @if ($faq)@include('seo.abroad.faq')@endif

    <section class="mx-auto max-w-6xl px-4 pt-16">
        <h2 class="text-2xl font-extrabold tracking-tight md:text-3xl">What to read next</h2>
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($related as $guide)@include('seo.abroad.guide-card')@endforeach</div>
    </section>
@endsection
