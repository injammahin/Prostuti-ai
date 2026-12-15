@extends('seo.abroad.layout')
@section('content')
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
            @include('seo.partials.crumbs')
            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight text-balance md:text-5xl">{{ $t('Official websites, all in one place') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $t('Skip the adverts in search results. These are the government, scholarship and test sites that our guides are based on.') }}</p>
        </div>
    </section>
@php $host = fn (string $url): string => preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)); @endphp
    <div class="mx-auto grid max-w-6xl gap-6 px-4 pt-10 md:grid-cols-2">
        @foreach ($groups as $group => $links)
            @php $guide = $countries->firstWhere('name', $group); @endphp
            <section class="rounded-[5px] border border-slate-200 p-6">
                <h2 class="flex items-center gap-3 text-xl font-extrabold">@if ($guide)<img src="/images/abroad/flags/{{ $guide['slug'] }}.svg" alt="" width="30" height="20" loading="lazy" class="h-5 w-[30px] rounded-[2px] object-cover">@endif{{ $t($group) }}</h2>
                <ul class="mt-4 space-y-3 text-[15px]">@foreach ($links as [$label, $url])<li><a href="{{ $url }}" target="_blank" rel="noopener" class="font-semibold text-abroad-blue underline underline-offset-4">{{ $label }}</a><span class="block text-sm text-slate-500">{{ $host($url) }}</span></li>@endforeach</ul>
                @if ($guide)<a href="{{ $guide['url'] }}" class="mt-5 inline-block text-sm font-bold hover:underline">{{ $t('Read our :name guide', [':name' => $group]) }}</a>@endif
            </section>
        @endforeach
    </div>
@endsection
