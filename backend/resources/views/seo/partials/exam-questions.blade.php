{{-- Common questions about an exam's stages, marks and preparation. --}}
<section class="card mt-6 p-4 sm:p-6">
    <h3 class="text-lg font-semibold">{{ $exam['name'] }}: common questions <span class="bn" lang="bn">(সাধারণ জিজ্ঞাসা)</span></h3>
    <dl class="mt-3 space-y-4 text-sm leading-relaxed">
        <div><dt class="font-semibold">How many stages does the {{ $exam['name'] }} have?</dt><dd class="mt-1">{{ count($exam['stages']) }}: {{ collect($exam['stages'])->pluck('type')->join(', ', ' and ') }}. The syllabus followed here is {{ $exam['syllabusVersion'] }}, set by {{ $exam['org'] }}.</dd></div>
        @foreach ($exam['stages'] as $stage)
            <div><dt class="font-semibold">What are the marks, time and pass mark of the {{ $stage['type'] }}?</dt><dd class="mt-1">{{ $stage['marks'] }} marks in {{ $stage['duration'] }}. Negative marking: {{ $stage['negative'] }}. Pass mark: {{ $stage['pass'] }}.@if ($stage['subjects']) The largest parts are {{ collect($stage['subjects'])->sortByDesc(fn (array $subject): float => (float) $subject[2])->take(3)->map(fn (array $subject): string => "{$subject[0]} ({$subject[2]})")->join(', ', ' and ') }}, so give them the most time.@endif</dd></div>
        @endforeach
        <div><dt class="font-semibold">How should I prepare?</dt><dd class="mt-1">Study subject by subject in the order of marks above, practise past questions with their explanations, then sit full timed model tests and review every wrong answer. Always confirm the latest syllabus and dates in the official circular from {{ $exam['org'] }}. <span class="bn" lang="bn">সর্বশেষ সিলেবাস ও তারিখ অফিসিয়াল বিজ্ঞপ্তিতে মিলিয়ে নিন।</span></dd></div>
    </dl>
</section>
