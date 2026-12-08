@php $letters = ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ']; @endphp
<article class="bn mx-auto max-w-4xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.45rem] leading-snug font-extrabold md:text-[1.9rem]">{{ $inst['name_bn'] }} {{ $unit['name_bn'] }} ভর্তি প্রশ্ন সমাধান {{ $set['session'] }}</h1>
    <p class="mt-2 text-sm text-muted-foreground">
        {{ $set['session'] }} সেশন
        @if ($set['total_marks']) · পূর্ণমান {{ \App\Services\Bangla::digits($set['total_marks']) }}@endif
        @if ($set['duration_min']) · সময় {{ \App\Services\Bangla::digits($set['duration_min']) }} মিনিট@endif
        @if ($set['negative_mark']) · ভুল উত্তরে কাটা যাবে {{ $set['negative_mark'] }}@endif
    </p>

    @if ($questions->isEmpty())
        <p class="mt-6 rounded-xl border bg-secondary/50 p-5">এই সেশনের প্রশ্ন শীঘ্রই যোগ করা হবে। <a href="{{ $unitPath }}" class="font-semibold text-primary">অন্য সেশনের প্রশ্ন দেখুন →</a></p>
    @else
        @include('seo.partials.signin', ['topic' => "admission {$inst['name_bn']} {$unit['name_bn']}"])
        <ol class="mt-6 space-y-5">
            @foreach ($questions as $question)
                <li @if ($question['number_in_paper']) id="q{{ $question['number_in_paper'] }}" @endif class="card p-5">
                    <p class="font-semibold leading-relaxed"><span class="text-primary">{{ \App\Services\Bangla::digits($question['number_in_paper'] ?: $loop->iteration) }}.</span> {{ strip_tags((string) $question['body']) }}</p>
                    @if (! empty($question['options']))
                        <ul class="mt-3 grid gap-2 text-[0.95rem] sm:grid-cols-2">
                            @foreach ($question['options'] as $index => $option)
                                <li @class(['rounded-lg border px-3 py-2', 'border-success font-semibold text-success-ink' => $index === $question['answer_index']])>{{ $letters[$index] ?? $index + 1 }}) {{ strip_tags((string) $option) }}</li>
                            @endforeach
                        </ul>
                        @if (isset($question['options'][$question['answer_index']]))
                            <p class="mt-2 text-sm font-semibold text-success-ink">সঠিক উত্তর: {{ $letters[$question['answer_index']] ?? '' }}) {{ strip_tags((string) $question['options'][$question['answer_index']]) }}</p>
                        @endif
                    @endif
                    @if (filled($question['explanation']))
                        <p class="mt-2 text-sm leading-relaxed text-muted-foreground"><strong>ব্যাখ্যা:</strong> {{ strip_tags((string) $question['explanation']) }}</p>
                    @endif
                    @if (! empty($question['subject']['name_bn']) || isset($pages[$question['id']]))
                        <p class="mt-2 text-xs text-muted-foreground">
                            @if (! empty($question['subject']['name_bn']))বিষয়: {{ $question['subject']['name_bn'] }}@endif
                            @isset($pages[$question['id']])@if (! empty($question['subject']['name_bn'])) · @endif<a href="{{ $pages[$question['id']]['path'] }}" class="font-semibold text-primary">এই প্রশ্নের পাতা</a>@endisset
                        </p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    <section class="mt-8 rounded-2xl border border-primary/20 bg-primary/5 p-5">
        <h2 class="text-lg font-bold">আরও প্রস্তুতি নিন</h2>
        <ul class="mt-3 grid gap-2 text-[0.95rem] sm:grid-cols-2">
            <li><a href="{{ $unitPath }}" class="font-semibold text-primary">{{ $unit['name_bn'] }}-এর অন্য সেশনের প্রশ্ন →</a></li>
            <li><a href="/admission/{{ $inst['code'] }}" class="font-semibold text-primary">{{ $inst['name_bn'] }}-এর সব ইউনিট →</a></li>
            <li><a href="/admission" class="font-semibold text-primary">সব বিশ্ববিদ্যালয়ের ভর্তি প্রশ্ন →</a></li>
            <li><a href="/signup" rel="nofollow" class="font-semibold text-primary">ফ্রি অ্যাকাউন্ট খুলে অনুশীলন করুন →</a></li>
        </ul>
    </section>
</article>
