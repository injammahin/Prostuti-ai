@extends('seo.abroad.layout')
@section('content')
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
            @include('seo.partials.crumbs')
            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight text-balance md:text-5xl">Guides for every step of studying abroad</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">Long, practical guides written in plain English. Start with the step you are on now.</p>
            <nav class="mt-6 flex flex-wrap gap-2 [&_a]:rounded-[5px] [&_a]:border [&_a]:border-slate-300 [&_a]:bg-white [&_a]:px-4 [&_a]:py-2 [&_a]:text-sm [&_a]:font-semibold" aria-label="Topics">@foreach ($topics as $topic => $items)<a href="#{{ \Illuminate\Support\Str::slug($topic) }}" class="hover:border-abroad-blue hover:text-abroad-blue">{{ $topic }} <span class="text-slate-500">{{ $items->count() }}</span></a>@endforeach</nav>
        </div>
    </section>
    <div class="mx-auto max-w-6xl px-4">
        @foreach ($topics as $topic => $items)
            <section id="{{ \Illuminate\Support\Str::slug($topic) }}" class="scroll-mt-20 pt-14">
                <h2 class="text-2xl font-extrabold tracking-tight md:text-3xl">{{ $topic }}</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($items as $guide)@include('seo.abroad.guide-card')@endforeach</div>
            </section>
        @endforeach
    </div>
@endsection
