<div class="mx-auto max-w-4xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    @isset($exam['seo'])
        <h1 class="bn text-[1.35rem] leading-tight font-bold md:text-[1.7rem]" lang="bn">{{ $exam['seo']['heading'][1] }}</h1>
    @else
        <h1 class="text-[1.35rem] leading-tight font-bold md:text-[1.7rem]">{{ $exam['name'] }} <span class="bn" lang="bn">({{ $exam['nameBn'] }})</span></h1>
    @endisset
    <p class="mt-1 text-sm text-muted-foreground">{{ $exam['org'] }} · Syllabus: {{ $exam['syllabusVersion'] }}</p>
    <p class="mt-4 leading-relaxed">{{ $exam['summary'] }}</p>
    @if ($questionsPath)
        <p class="mt-3"><a href="{{ $questionsPath }}" class="font-semibold text-primary">{{ $exam['name'] }}: questions with answers and explanations</a></p>
    @endif
    @isset($exam['circular'])
        <section class="card bn mt-6 p-4 sm:p-6" lang="bn">
            <h2 class="text-xl font-semibold">এক নজরে বিজ্ঞপ্তি</h2>
            <dl class="mt-2 divide-y text-sm">
                @foreach ($exam['circular']['facts'] as [, $name, , $value])
                    <div class="grid gap-x-4 py-2 sm:grid-cols-[10rem_1fr]"><dt class="text-muted-foreground">{{ $name }}</dt><dd class="font-medium">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-primary">@foreach ($exam['circular']['links'] as [$href, , $label])<a href="{{ $href }}">{{ $label }}</a>@endforeach</p>
        </section>
    @endisset
    @foreach ($exam['stages'] as $stage)
        <section class="card mt-6 p-4 sm:p-6">
            <h2 class="text-xl font-semibold">{{ $exam['name'] }} — {{ $stage['type'] }}</h2>
            <p class="mt-2 text-sm">Total marks: {{ $stage['marks'] }} · Time: {{ $stage['duration'] }} · Negative: {{ $stage['negative'] }} · Pass: {{ $stage['pass'] }}</p>
            @isset($stage['note'])<p class="mt-2 text-sm italic">{{ $stage['note'][0] }} <span class="bn" lang="bn">{{ $stage['note'][1] }}</span></p>@endisset
            @if ($stage['subjects'])
                <table class="mt-4 w-full border-collapse text-sm">
                    <thead><tr><th class="border px-3 py-2 text-left">Subject / বিষয়ের নাম</th><th class="border px-3 py-2">Marks / নম্বর</th></tr></thead>
                    <tbody>
                        @foreach ($stage['subjects'] as [$name, $nameBn, $marks])
                            <tr><td class="border px-3 py-2">{{ $name }} <span class="bn" lang="bn">({{ $nameBn }})</span></td><td class="border px-3 py-2 text-center">{{ $marks }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endforeach
    <section class="card mt-6 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $exam['name'] }}: common questions <span class="bn" lang="bn">(সাধারণ জিজ্ঞাসা)</span></h2>
        <dl class="mt-3 space-y-4 text-sm leading-relaxed">
            <div><dt class="font-semibold">How many stages does the {{ $exam['name'] }} have?</dt><dd class="mt-1">{{ count($exam['stages']) }}: {{ collect($exam['stages'])->pluck('type')->join(', ', ' and ') }}. The syllabus followed here is {{ $exam['syllabusVersion'] }}, set by {{ $exam['org'] }}.</dd></div>
            @foreach ($exam['stages'] as $stage)
                <div><dt class="font-semibold">What are the marks, time and pass mark of the {{ $stage['type'] }}?</dt><dd class="mt-1">{{ $stage['marks'] }} marks in {{ $stage['duration'] }}. Negative marking: {{ $stage['negative'] }}. Pass mark: {{ $stage['pass'] }}.@if ($stage['subjects']) The largest parts are {{ collect($stage['subjects'])->sortByDesc(fn (array $subject): float => (float) $subject[2])->take(3)->map(fn (array $subject): string => "{$subject[0]} ({$subject[2]})")->join(', ', ' and ') }}, so give them the most time.@endif</dd></div>
            @endforeach
            <div><dt class="font-semibold">How should I prepare?</dt><dd class="mt-1">Study subject by subject in the order of marks above, practise past questions with their explanations, then sit full timed model tests and review every wrong answer. Always confirm the latest syllabus and dates in the official circular from {{ $exam['org'] }}. <span class="bn" lang="bn">সর্বশেষ সিলেবাস ও তারিখ অফিসিয়াল বিজ্ঞপ্তিতে মিলিয়ে নিন।</span></dd></div>
        </dl>
        <p class="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-sm font-semibold text-primary">
            @if ($questionsPath)<a href="{{ $questionsPath }}">Past questions with answers</a>@endif
            <a href="/blog">Preparation guides</a>
            <a href="/notices">Latest job circulars</a>
            <a href="/current-affairs">Weekly current affairs</a>
        </p>
    </section>
    @if ($notices->isNotEmpty())
        <h2 class="mt-8 mb-3 font-semibold">Notices</h2>
        <ul class="space-y-3">@foreach ($notices as $notice)@include('seo.partials.notice-card')@endforeach</ul>
    @endif
</div>
