@php
    $open = $notices->filter(fn (array $n): bool => in_array($n['status'] ?? null, ['open', 'closing'], true));
    $today = now(config('app.student_timezone') ?: 'Asia/Dhaka')->toDateString();
    $soon = $open->filter(fn (array $n): bool => $n['applyUntil'] && $n['applyUntil'] >= $today)->sortBy('applyUntil')->take(5);
@endphp
<div class="mx-auto max-w-5xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.35rem] leading-tight font-bold md:text-[1.7rem]">Exams &amp; job circulars <span class="bn text-lg font-semibold text-muted-foreground" lang="bn">পরীক্ষা ও নিয়োগ বিজ্ঞপ্তি</span></h1>
    <p class="mt-1 text-sm text-muted-foreground">{{ $open->count() }} circulars are open right now. Pick a type to see them, or prepare for your exam below.</p>

    <h2 class="mt-6 mb-3 text-[1.05rem] font-bold">Open circulars by type <span class="bn font-semibold text-muted-foreground" lang="bn">(ধরন অনুযায়ী চলমান বিজ্ঞপ্তি)</span></h2>
    <ul class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
        @foreach (\App\Models\Notice::CATEGORIES as $key => [$name, $nameBn])
            <li><a href="/notices/category/{{ $key }}" class="card block p-3.5"><span class="block font-semibold">{{ $name }} <span class="bn text-sm text-muted-foreground" lang="bn">{{ $nameBn }}</span></span><span class="text-lg font-extrabold">{{ $open->where('category', $key)->count() }}</span> <span class="text-sm text-muted-foreground">open</span></a></li>
        @endforeach
    </ul>

    @if ($soon->isNotEmpty())
        <h2 class="mt-8 mb-3 text-[1.05rem] font-bold">Closing soon <span class="bn font-semibold text-muted-foreground" lang="bn">(শেষ সময় ঘনিয়ে এসেছে)</span></h2>
        <ul class="space-y-3">@foreach ($soon as $notice)@include('seo.partials.notice-card')@endforeach</ul>
    @endif

    <h2 class="mt-8 mb-3 text-[1.05rem] font-bold">Prepare for your exam <span class="bn font-semibold text-muted-foreground" lang="bn">(পরীক্ষার প্রস্তুতি)</span></h2>
    <ul class="grid gap-3 md:grid-cols-2">
        @foreach ($exams as $exam)
            <li class="card p-4">
                <h3 class="font-semibold"><a href="{{ \App\Services\ExamPages::syllabusPath($exam['slug']) }}">{{ $exam['name'] }}</a></h3>
                <p class="bn text-sm text-muted-foreground" lang="bn">{{ $exam['nameBn'] }} · {{ $exam['orgShort'] }}</p>
                <p class="mt-2 text-sm text-muted-foreground">{{ $exam['summary'] }}</p>
            </li>
        @endforeach
    </ul>
</div>
