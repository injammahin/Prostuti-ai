@extends('seo.abroad.layout')
@section('content')
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
            @include('seo.partials.crumbs')
            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight text-balance md:text-5xl">{{ $t('Compare study destinations') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $t('Choose the countries you are thinking about. The table shows official figures, with a link to the full guide for each.') }}</p>
        </div>
    </section>
    <div class="mx-auto max-w-6xl px-4 pt-10" data-compare>
        <fieldset class="flex flex-wrap gap-2"><legend class="mb-3 font-bold">{{ $t('Countries to show') }}</legend>
            @foreach ($countries as $country)
                <label class="flex cursor-pointer items-center gap-2 rounded-[5px] border border-slate-300 px-3 py-2 text-sm font-semibold has-checked:border-abroad-blue has-checked:bg-abroad-blue/10"><input type="checkbox" checked value="{{ $country['slug'] }}" class="size-4 accent-abroad-blue"><img src="/images/abroad/flags/{{ $country['slug'] }}.svg" alt="" width="21" height="14" class="h-3.5 w-[21px] rounded-[2px] object-cover">{{ $country['name'] }}</label>
            @endforeach
        </fieldset>
        <div class="mt-8 overflow-x-auto rounded-[5px] border border-slate-200">
            <table class="w-full text-left text-[15px]">
                <thead><tr class="bg-abroad-ink text-white"><th scope="col" class="sticky left-0 z-10 min-w-36 bg-abroad-ink p-4">{{ $t('Compare') }}</th>@foreach ($countries as $country)<th scope="col" data-col="{{ $country['slug'] }}" class="min-w-48 p-4"><a href="{{ $country['url'] }}" class="hover:underline">{{ $country['name'] }}</a></th>@endforeach</tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($rows as $label => $key)
                        <tr class="align-top"><th scope="row" class="sticky left-0 z-10 bg-slate-50 p-4">{{ $t($label) }}</th>@foreach ($countries as $country)<td data-col="{{ $country['slug'] }}" class="p-4 leading-relaxed">{{ $country['quick'][$key] }}</td>@endforeach</tr>
                    @endforeach
                    <tr class="align-top"><th scope="row" class="sticky left-0 z-10 bg-slate-50 p-4">{{ $t('Main intake') }}</th>@foreach ($countries as $country)<td data-col="{{ $country['slug'] }}" class="p-4 leading-relaxed">{{ $country['intakes'][0] }}</td>@endforeach</tr>
                    <tr><th scope="row" class="sticky left-0 z-10 bg-slate-50 p-4">{{ $t('Full guide') }}</th>@foreach ($countries as $country)<td data-col="{{ $country['slug'] }}" class="p-4"><a href="{{ $country['url'] }}" class="font-bold text-abroad-blue underline underline-offset-4">{{ $t('Study in :in', [':in' => $country['in']]) }}</a></td>@endforeach</tr>
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-sm text-slate-500">{{ $t('Last checked :date', [':date' => $checked]) }}. {{ $t('Where a government does not publish one fixed figure, we send you to the official page and do not guess.') }}</p>

        <h2 class="mt-14 text-2xl font-extrabold tracking-tight md:text-3xl">{{ $t('How to choose') }}</h2>
        <div class="mt-6 grid gap-x-10 gap-y-8 leading-relaxed text-slate-700 md:grid-cols-2">
            <div><h3 class="text-lg font-bold text-abroad-ink">{{ $t('If you must keep costs predictable') }}</h3><p class="mt-2">{{ $t('The UK and Canada publish the exact amount you must show. Malaysia publishes every processing fee. You can budget to the last unit before you apply.') }}</p></div>
            <div><h3 class="text-lg font-bold text-abroad-ink">{{ $t('If you need to work during term') }}</h3><p class="mt-2">{{ $t('Japan allows 28 hours a week with permission, Canada 24 hours and Australia 48 hours a fortnight. In the USA you are limited to campus jobs, and Malaysia allows work only in breaks.') }}</p></div>
            <div><h3 class="text-lg font-bold text-abroad-ink">{{ $t('If you want to stay and work') }}</h3><p class="mt-2">{{ $t('Look at the graduate route first. A STEM degree in the USA can give 36 months in total. In the UK, the Graduate visa drops to 18 months for applications from 1 January 2027.') }}</p></div>
            <div><h3 class="text-lg font-bold text-abroad-ink">{{ $t('If you need a scholarship') }}</h3><p class="mt-2">{{ $t('Start with the country whose government funds students like you. Japan, Germany, South Korea and the UK all run national schemes. See the') }} <a href="{{ $link('scholarships') }}" class="font-bold text-abroad-blue underline">{{ $t('scholarship list') }}</a>.</p></div>
        </div>
    </div>
@endsection
