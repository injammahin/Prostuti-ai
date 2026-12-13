<div class="bn mx-auto max-w-4xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.5rem] leading-tight font-extrabold md:text-[2rem]">{{ $tool['h1'] }} <span class="block text-lg font-semibold text-muted-foreground" lang="en">{{ $tool['h1En'] }}</span></h1>
    <p class="mt-3 leading-relaxed">{{ $tool['intro'] }}</p>
    <div class="mt-8 space-y-8 leading-relaxed">
        @foreach ($tool['sections'] as $section)
            <section>
                <h2 class="text-xl font-bold">{{ $section['heading'] }}</h2>
                @foreach ($section['paragraphs'] ?? [] as $paragraph)
                    <p class="mt-2">{{ $paragraph }}</p>
                @endforeach
                @if (! empty($section['list']))
                    <ul class="mt-2 list-disc space-y-1.5 pl-5">@foreach ($section['list'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                @endif
                @if (! empty($section['steps']))
                    <ol class="mt-2 list-decimal space-y-1.5 pl-5">@foreach ($section['steps'] as $item)<li>{{ $item }}</li>@endforeach</ol>
                @endif
                @if (! empty($section['note']))
                    <p class="mt-3 rounded-xl bg-muted px-4 py-3 text-sm">{{ $section['note'] }}</p>
                @endif
            </section>
        @endforeach
        <section>
            <h2 class="text-xl font-bold">সাধারণ জিজ্ঞাসা (FAQ)</h2>
            <dl class="mt-2 space-y-3">
                @foreach ($tool['faq'] as [$question, $answer])
                    <div><dt class="font-semibold">{{ $question }}</dt><dd class="mt-1 text-muted-foreground">{{ $answer }}</dd></div>
                @endforeach
            </dl>
        </section>
    </div>
    <p class="mt-8 text-sm">আরও দেখুন: <a href="/age-calculator" class="font-semibold text-primary">বয়স ক্যালকুলেটর</a> · <a href="/notices" class="font-semibold text-primary">চলমান সরকারি চাকরির বিজ্ঞপ্তি</a></p>
</div>
