@php
    $latest = collect($notices)->first(fn (array $notice): bool => ($notice['isNew'] ?? false) && $notice['type'] !== 'other');
    $button = 'inline-flex h-[3.25rem] shrink-0 items-center justify-center gap-2 rounded-full px-7 text-base font-semibold whitespace-nowrap';
@endphp
{{-- The hero is the same as React's (Landing.jsx): change both together, so nothing moves when React starts. --}}
<div class="bn" lang="bn">
<section class="relative isolate -mt-16 overflow-hidden bg-white pt-16 md:-mt-[4.5rem] md:pt-[4.5rem]">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 pt-8 pb-14 md:pt-14 lg:grid-cols-[1.02fr_1fr] lg:pb-20">
        <div>
            @if ($latest)
                <a href="/notices/{{ $latest['slug'] }}" class="inline-flex items-center gap-2 rounded-full border border-primary/15 bg-white/80 py-1.5 pr-3.5 pl-1.5 text-xs font-semibold shadow-card sm:text-sm"><span class="rounded-full bg-primary px-2.5 py-0.5 text-[0.68rem] font-bold text-primary-foreground">নতুন</span><span class="line-clamp-1">{{ $latest['heading'] ?? $latest['title'] }}</span><span class="w-2.5 shrink-0"></span></a>
            @endif
            <h1 class="mt-6 text-[2.1rem] leading-[1.35] font-semibold text-balance sm:text-[2.9rem] lg:text-[3.1rem]">বাংলাদেশে ফ্রি <span class="relative inline-block text-primary">বিসিএস</span> ও সরকারি চাকরির পরীক্ষার প্রস্তুতি</h1>
            @php($chip = 'inline-flex min-h-11 items-center gap-1.5 rounded-full px-3.5 text-sm font-semibold shadow-card')
            <div class="mt-5 flex flex-wrap gap-2"><a href="/daily" class="{{ $chip }} border border-primary bg-primary text-primary-foreground">⚡ আজকের কুইজ</a><a href="/bcs" class="{{ $chip }} border bg-card">বিসিএস প্রশ্ন</a>@if ($latestPaper = collect($papers)->first())<a href="{{ $latestPaper['path'] }}" class="{{ $chip }} border bg-card">{{ $latestPaper['name_bn'] }} সমাধান</a>@endif</div>
            <p class="mt-4 max-w-lg text-lg font-semibold md:text-xl">বিসিএস ও সব সরকারি চাকরির প্রস্তুতি এখন আরও স্মার্ট।</p>
            <p class="mt-5 max-w-lg text-base leading-relaxed text-muted-foreground md:text-lg">বিসিএস প্রস্তুতি এক অ্যাপে: ১০ম থেকে ৫০তম বিসিএস প্রশ্ন সমাধান (BCS question solution), সময় ধরে মডেল টেস্ট, প্রতিদিনের কুইজ ও যাচাইকৃত পরীক্ষার তারিখ। সম্পূর্ণ ফ্রি।</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row"><a href="/signup" rel="nofollow" class="{{ $button }} bg-primary text-primary-foreground">ফ্রি অ্যাকাউন্ট খুলুন</a><a href="/login" rel="nofollow" class="{{ $button }} border bg-card">অতিথি হিসেবে দেখুন</a></div>
            <a href="/bcs" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary">বিগত বিসিএস প্রশ্ন ও সমাধান — ফ্রি</a>
            <div class="mt-8 flex items-center gap-4">
                <div class="flex -space-x-3">@foreach (['bd-1', 'bd-2', 'bd-3', 'bd-4'] as $avatar)<img src="/avatars/{{ $avatar }}.jpg" alt="bd3schools শিক্ষার্থী {{ $loop->iteration }}" width="40" height="40" class="size-10 rounded-full object-cover ring-[3px] ring-white">@endforeach</div>
                <div class="text-sm"><p class="font-bold">ফ্রি প্রশ্নব্যাংক · Pro মাত্র ৳{{ \App\Services\Bangla::digits((string) \App\Services\BkashPayments::price()) }}</p><p class="text-muted-foreground">বিসিএস · এনটিআরসিএ · প্রাইমারি · ব্যাংক</p></div>
            </div>
        </div>
        <div class="relative mx-auto w-full max-w-[26.5rem]"><div class="relative grid aspect-square w-full place-items-center"><img src="/illustrations/study-desk.webp" srcset="/illustrations/study-desk-480.webp 480w, /illustrations/study-desk.webp 900w" sizes="(min-width: 448px) 424px, 92vw" alt="বিসিএস ও সরকারি চাকরির পরীক্ষার প্রস্তুতি নিচ্ছেন একজন শিক্ষার্থী" width="900" height="900" decoding="async" fetchpriority="high" class="relative w-full object-contain mix-blend-multiply [filter:brightness(1.04)_contrast(1.06)]"></div></div>
    </div>
</section>
<section class="mx-auto max-w-6xl px-4 pt-10">
    <h2 class="text-2xl font-bold">বিগত বিসিএস প্রশ্ন ও সমাধান</h2>
    <p class="mt-1.5 text-muted-foreground">সব বিসিএস প্রিলিমিনারি প্রশ্নপত্র, নতুন থেকে পুরোনো। উত্তর ও ব্যাখ্যাসহ প্রতিটি প্রশ্ন পড়ুন, অথবা −০.৫ নেগেটিভ মার্কিংসহ সময় ধরে পুরো পরীক্ষা দিন।</p>
    <ul class="mt-4 flex flex-wrap gap-2">
        @foreach ($papers as $paper)
            <li><a href="{{ $paper['path'] }}" class="inline-block rounded-full border px-3.5 py-1.5 text-sm font-semibold">{{ $paper['name_bn'] }}</a></li>
        @endforeach
        <li><a href="/bcs" class="inline-block rounded-full border px-3.5 py-1.5 text-sm font-semibold text-primary">সব বিসিএস প্রশ্ন দেখুন</a></li>
    </ul>
</section>
<section class="mx-auto max-w-6xl px-4 pt-16">
    <h2 class="text-[1.8rem] font-semibold">সার্কুলার থেকে ভাইভা, সব এক জায়গায়</h2>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($content['features'] ?? [] as $feature)
            <div class="card p-6">
                <h3 class="text-lg font-bold">{{ $feature['titleBn'] }}</h3>
                <p class="mt-1.5 text-sm text-muted-foreground">{{ $feature['textBn'] }}</p>
                <ul class="mt-3 space-y-1 text-sm">@foreach ($feature['pointsBn'] as $point)<li>{{ $point }}</li>@endforeach</ul>
            </div>
        @endforeach
    </div>
</section>
<section class="mx-auto max-w-6xl px-4 pt-16">
    <h2 class="text-[1.75rem] font-extrabold">ভালো স্কোরের তিন ধাপ</h2>
    <ol class="mt-5 space-y-3">
        @foreach ($content['steps'] ?? [] as $step)
            <li class="card p-4"><b>{{ $step[2] }}</b> <span class="text-sm text-muted-foreground">{{ $step[3] }}</span></li>
        @endforeach
    </ol>
</section>
<section class="mx-auto max-w-6xl px-4 pt-16">
    <h2 class="text-[1.05rem] font-bold">সর্বশেষ যাচাইকৃত নোটিশ</h2>
    <ul class="mt-3 grid gap-3 md:grid-cols-2">@foreach ($notices as $notice)@include('seo.partials.notice-card')@endforeach</ul>
</section>
<section class="mx-auto max-w-6xl px-4 pt-16">
    <h2 class="text-[1.05rem] font-bold">যেসব পরীক্ষার প্রস্তুতি</h2>
    <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($content['exams'] ?? [] as $exam)
            <li class="card p-4"><a href="{{ \App\Services\ExamPages::syllabusPath($exam['slug']) }}" class="font-bold">{{ $exam['nameBn'] }}</a> <span class="block text-sm text-muted-foreground" lang="en">{{ $exam['name'] }}</span></li>
        @endforeach
    </ul>
</section>
<section class="mx-auto max-w-6xl px-4 pt-16">
    <h2 class="text-[1.05rem] font-bold">প্রস্তুতি গাইড ও সার্কুলার</h2>
    <ul class="mt-3 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($posts as $post)
            <li class="card p-5"><a href="{{ $post['url'] }}" class="bn font-bold" lang="{{ $post['lang'] }}">{{ $post['title'] }}</a><p class="bn mt-1 text-sm text-muted-foreground">{{ $post['excerpt'] }}</p></li>
        @endforeach
    </ul>
</section>
<section class="mx-auto max-w-6xl px-4 pt-16">
    <h2 class="text-2xl font-extrabold">প্রশ্ন আছে?</h2>
    <div class="card mt-4 px-5">
        @foreach ($content['faqs'] ?? [] as $faq)
            <h3 class="pt-4 text-[0.95rem] font-semibold">{{ $faq[2] }}</h3>
            <p class="pb-4 text-muted-foreground">{{ $faq[3] }}</p>
        @endforeach
    </div>
</section>
</div>
