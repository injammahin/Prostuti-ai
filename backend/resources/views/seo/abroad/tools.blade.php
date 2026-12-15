@extends('seo.abroad.layout')
@section('content')
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
            @include('seo.partials.crumbs')
            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight text-balance md:text-5xl">{{ $t('Free study abroad tools') }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $t('No sign-up and no hidden steps. Everything runs in your browser.') }}</p>
        </div>
    </section>
    <div class="mx-auto max-w-6xl px-4 pt-4">@include('seo.abroad.tool-grid')</div>
@endsection
