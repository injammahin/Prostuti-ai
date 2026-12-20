@php $letters = $question['lang'] === 'bn' ? ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'] : ['A', 'B', 'C', 'D', 'E', 'F']; @endphp
<article class="bn mx-auto max-w-3xl px-4 py-6 md:py-10" lang="{{ $question['lang'] }}">
    @include('seo.partials.crumbs')
    <p class="text-sm font-semibold text-primary">{{ $paper['name_bn'] }}@if ($question['number']) · প্রশ্ন {{ \App\Services\Bangla::digits($question['number']) }}@endif</p>
    <h1 class="mt-1 text-[1.35rem] leading-snug font-bold whitespace-pre-line md:text-[1.8rem]">{{ $question['body'] }}</h1>
    @include('seo.partials.updated')
    <ul class="mt-5 grid gap-2 sm:grid-cols-2">
        @foreach ($question['options'] as $index => $option)
            <li @class(['rounded-xl border px-4 py-3', 'border-success font-semibold text-success-ink' => $index === $question['answer']])>{{ $letters[$index] ?? $index + 1 }}) {{ $option }}</li>
        @endforeach
    </ul>
    <section class="mt-5 rounded-2xl border border-success/40 bg-success/5 p-5">
        <h2 class="text-lg font-bold text-success-ink">সঠিক উত্তর: {{ $letters[$question['answer']] ?? $question['answer'] + 1 }}) {{ $question['options'][$question['answer']] ?? '' }}</h2>
        @if ($summary)<p class="mt-2 leading-relaxed"><strong>সংক্ষেপে:</strong> {{ $summary }}</p>@endif
    </section>
    <h2 class="mt-6 text-lg font-bold">ব্যাখ্যা (Explanation)</h2>
    <p class="mt-2 leading-relaxed break-words whitespace-pre-line">{{ trim($question['explanation']) }}</p>
    @include('seo.partials.signin', ['topic' => "{$paper['name']} {$paper['name_bn']}"])
    <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
        <div class="card p-4"><dt class="text-muted-foreground">যে পরীক্ষায় এসেছে (Exam)</dt><dd class="mt-1">@if ($paper['anchor'])<a href="{{ $paper['anchor'] }}" class="font-semibold text-primary">{{ $paper['name_bn'] }} ({{ $paper['name'] }}{{ $paper['year'] && ! str_contains($paper['name'], (string) $paper['year']) ? ", {$paper['year']}" : '' }})</a>@else{{ $paper['name_bn'] }} ({{ $paper['name'] }})@endif @foreach ($question['also'] as $other), <a href="{{ $other['path'] }}" class="font-semibold text-primary">{{ $other['name'] }}</a>@endforeach</dd></div>
        <div class="card p-4"><dt class="text-muted-foreground">বিষয় (Subject)</dt><dd class="mt-1">@if ($question['subject']['path'])<a href="{{ $question['subject']['path'] }}" class="font-semibold text-primary">{{ $question['subject']['name_bn'] }} ({{ $question['subject']['name'] }})</a>@else{{ $question['subject']['name_bn'] }} ({{ $question['subject']['name'] }})@endif</dd></div>
    </dl>
    @if ($previous || $next)
        <nav class="mt-6 grid gap-3 text-sm sm:grid-cols-2" aria-label="আগের ও পরের প্রশ্ন">
            @if ($previous)<a href="{{ $previous['path'] }}" rel="prev" class="card block p-4"><span class="text-muted-foreground">← আগের প্রশ্ন</span><span class="mt-1 block font-semibold text-primary">{{ $previous['title'] }}</span></a>@else<span></span>@endif
            @if ($next)<a href="{{ $next['path'] }}" rel="next" class="card block p-4 sm:text-right"><span class="text-muted-foreground">পরের প্রশ্ন →</span><span class="mt-1 block font-semibold text-primary">{{ $next['title'] }}</span></a>@endif
        </nav>
    @endif
    @include('seo.partials.share', ['path' => $question['page'], 'title' => $question['body']])
    <p class="mt-4 text-sm"><a href="/contact#question={{ $question['id'] }}" rel="nofollow" class="text-muted-foreground underline">ভুল উত্তর জানান (Report a wrong answer)</a></p>
    @if ($related->isNotEmpty())
        <h2 class="mt-8 text-lg font-bold">একই ধরনের আরও প্রশ্ন ও উত্তর</h2>
        <ol class="mt-3 space-y-3">@foreach ($related as $other)@include('seo.partials.question-link', ['other' => $other])@endforeach</ol>
    @endif
    @if ($sameExam->isNotEmpty())
        <h2 class="mt-8 text-lg font-bold">{{ $paper['name_bn'] }}-এর আরও প্রশ্ন ও উত্তর</h2>
        <ol class="mt-3 space-y-3">@foreach ($sameExam as $other)@include('seo.partials.question-link', ['other' => $other])@endforeach</ol>
    @endif
    @if (! empty($faq))
        <section class="mt-8">
            <h2 class="text-lg font-bold">সাধারণ জিজ্ঞাসা (FAQ)</h2>
            <div class="mt-3 space-y-2">
                @foreach ($faq as $item)
                    <details class="card p-4" @if ($loop->first) open @endif>
                        <summary class="cursor-pointer font-semibold">{{ $item['q'] }}</summary>
                        <p class="mt-2 leading-relaxed text-[0.95rem]">{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
    <section class="mt-8 rounded-2xl border border-success/30 bg-success/5 p-5">
        <h2 class="text-lg font-bold">ফ্রি অ্যাকাউন্ট খুলে প্রস্তুতি আরও গুছিয়ে নিন</h2>
        <ul class="mt-3 grid gap-2 text-[0.95rem] sm:grid-cols-2">
            <li>✓ ভুল করা প্রশ্নগুলো আলাদা করে সেভ ও রিভিশন</li>
            <li>✓ প্রতিদিনের কুইজ, স্ট্রিক ও লিডারবোর্ড</li>
            <li>✓ বিষয়ভিত্তিক দুর্বলতা ও অগ্রগতির রিপোর্ট</li>
            <li>✓ নতুন চাকরির নোটিশ ও ফলাফলের নোটিফিকেশন</li>
        </ul>
        <a href="/signup" rel="nofollow" class="mt-4 inline-flex h-11 items-center rounded-full bg-primary px-6 font-semibold text-primary-foreground">বিনামূল্যে শুরু করুন →</a>
    </section>
    <section class="mt-8 rounded-2xl border border-primary/20 bg-primary/5 p-5">
        <h2 class="text-lg font-bold">এই ধরনের প্রশ্ন অনুশীলন করুন (Practise more)</h2>
        <ul class="mt-3 grid gap-2 text-[0.95rem] sm:grid-cols-2">
            @if ($paper['path'])<li><a href="{{ $paper['path'] }}" class="font-semibold text-primary">{{ $paper['more'] }} →</a></li>@endif
            @if ($question['subject']['path'])<li><a href="{{ $question['subject']['path'] }}" class="font-semibold text-primary">{{ $question['subject']['name_bn'] }}: বিগত সব প্রশ্ন →</a></li>@endif
            <li><a href="/model-tests" class="font-semibold text-primary">ফ্রি মডেল টেস্ট দিন (Model tests) →</a></li>
            <li><a href="/daily" class="font-semibold text-primary">আজকের ১০ প্রশ্নের কুইজ (Daily quiz) →</a></li>
            <li><a href="/current-affairs" class="font-semibold text-primary">সাপ্তাহিক সাম্প্রতিক বিষয়াবলি →</a></li>
        </ul>
    </section>
</article>
