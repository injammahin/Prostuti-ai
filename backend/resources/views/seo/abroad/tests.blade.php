@extends('seo.abroad.layout')
@section('content')
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
            @include('seo.partials.crumbs')
            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight text-balance md:text-5xl">{{ $t('Which English test should you take?') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $t('IELTS, PTE Academic, Duolingo and GRE compared on the things that change your decision: score, length, validity and fee.') }}</p>
        </div>
    </section>
@php $host = fn (string $url): string => preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)); @endphp
    <div class="mx-auto max-w-6xl space-y-12 px-4 pt-10">
        <p class="flex gap-3 rounded-[5px] border-l-4 border-abroad-blue bg-sky-50 p-5 leading-relaxed">@include('seo.abroad.icon', ['name' => 'shield', 'class' => 'mt-0.5 size-5 text-abroad-blue'])<span><strong>{{ $t('Check two lists before you book:') }}</strong> {{ $t('the tests your university accepts, and the tests your visa office accepts. They are not always the same.') }}</span></p>
        @foreach ($tests as $slug => $test)
            <section id="{{ $slug }}" class="scroll-mt-24 border-t border-slate-200 pt-10 first-of-type:border-0 first-of-type:pt-0">
                <h2 class="text-2xl font-extrabold tracking-tight md:text-3xl">{{ $test['name'] }}</h2>
                @if ($test['full'] !== $test['name'])<p class="mt-1 text-slate-500">{{ $test['full'] }}</p>@endif
                <p class="mt-4 text-lg leading-relaxed text-slate-700">{{ rtrim($test['use'], '.।') }}{{ $english ? '.' : '।' }}</p>
                <dl class="mt-6 divide-y divide-slate-200 border-y border-slate-200 text-[15px]">
                    @foreach ($test['facts'] as [$label, $value, $source])
                        <div class="grid gap-1 py-4 sm:grid-cols-[200px_1fr]"><dt class="font-bold">{{ $label }}</dt><dd class="leading-relaxed text-slate-700">{{ $value }} <a href="{{ $source }}" target="_blank" rel="noopener nofollow" class="text-sm font-semibold whitespace-nowrap text-abroad-blue hover:underline">{{ $host($source) }}</a></dd></div>
                    @endforeach
                </dl>
                <p class="mt-5 rounded-[5px] border-l-4 border-emerald-500 bg-emerald-50 p-4 leading-relaxed text-emerald-950"><strong>{{ $t('Tip:') }}</strong> {{ $test['tip'] }}</p>
            </section>
        @endforeach
        <p class="text-sm text-slate-500">{{ $t('Last checked :date', [':date' => $checked]) }}. {{ $t('Know your four IELTS scores? Work out your overall band with the') }} <a href="{{ $link('tools/ielts-band-calculator') }}" class="font-bold text-abroad-blue underline">{{ $t('band calculator') }}</a>.</p>
    </div>
@endsection
