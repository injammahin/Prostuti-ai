<article class="bn mx-auto max-w-3xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <p class="text-sm font-semibold text-primary">{{ $scopeLabel }} সাম্প্রতিক বিষয়াবলি{{ $item->topic ? " · {$item->topic}" : '' }}</p>
    <h1 class="mt-1 text-[1.35rem] leading-snug font-bold md:text-[1.8rem]">{{ $item->question }}</h1>
    @include('seo.partials.updated')
    <div class="mt-5 rounded-xl border border-success bg-success/10 px-4 py-3">
        <p class="text-lg font-semibold text-success-ink">উত্তর: {{ $item->answer }}</p>
        @if ($item->answer_en)<p class="mt-0.5 text-sm text-muted-foreground" lang="en">Answer: {{ $item->answer_en }}</p>@endif
    </div>
    <h2 class="mt-6 text-lg font-bold">ব্যাখ্যা (Explanation)</h2>
    <p class="mt-2 leading-relaxed">{{ $item->detail }}</p>
    @if ($item->question_en)
        <h2 class="mt-6 text-lg font-bold" lang="en">In English</h2>
        <p class="mt-2" lang="en"><strong>Q:</strong> {{ $item->question_en }}<br><strong>A:</strong> {{ $item->answer_en }}</p>
    @endif
    <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
        <div class="card p-4"><dt class="text-muted-foreground">সপ্তাহ (Week)</dt><dd class="mt-1"><a href="{{ $weekPath }}" class="font-semibold text-primary">{{ $weekLabel }}</a></dd></div>
        @if ($item->event_date)<div class="card p-4"><dt class="text-muted-foreground">ঘটনার তারিখ (Date)</dt><dd class="mt-1 font-semibold"><time datetime="{{ $item->event_date->toDateString() }}">{{ \App\Services\Bangla::date($item->event_date) }}</time></dd></div>@endif
        @if ($item->source_url)<div class="card p-4 sm:col-span-2"><dt class="text-muted-foreground">সূত্র (Source)</dt><dd class="mt-1"><a href="{{ $item->source_url }}" rel="nofollow noopener" target="_blank" class="font-semibold text-primary break-all">{{ $item->source_name ?: parse_url($item->source_url, PHP_URL_HOST) }}</a></dd></div>@endif
    </dl>
    @include('seo.partials.share', ['path' => $item->path(), 'title' => $item->question])
    @include('seo.partials.signin', ['topic' => 'current affairs'])
    @if ($related->isNotEmpty())
        <h2 class="mt-8 text-lg font-bold">এই সপ্তাহের আরও প্রশ্ন</h2>
        <ul class="mt-3 space-y-2">@foreach ($related as $other)<li><a href="{{ $other->path() }}" class="text-primary">{{ $other->question }}</a></li>@endforeach</ul>
    @endif
    <section class="mt-8 rounded-2xl border border-primary/20 bg-primary/5 p-5">
        <h2 class="text-lg font-bold">আরও অনুশীলন করুন (Practise more)</h2>
        <ul class="mt-3 grid gap-2 text-[0.95rem] sm:grid-cols-2">
            <li><a href="{{ $weekPath }}" class="font-semibold text-primary">এই সপ্তাহের সব প্রশ্ন →</a></li>
            <li><a href="{{ \App\Services\CurrentAffairPages::HUB }}" class="font-semibold text-primary">সব সপ্তাহের সাম্প্রতিক বিষয়াবলি →</a></li>
            <li><a href="/model-tests" class="font-semibold text-primary">ফ্রি মডেল টেস্ট দিন →</a></li>
            @if ($item->scope === 'national')
                <li><a href="/bcs/subject/bangladesh-affairs" class="font-semibold text-primary">বিসিএস বাংলাদেশ বিষয়াবলির বিগত প্রশ্ন →</a></li>
            @else
                <li><a href="/bcs/subject/international-affairs" class="font-semibold text-primary">বিসিএস আন্তর্জাতিক বিষয়াবলির বিগত প্রশ্ন →</a></li>
            @endif
        </ul>
    </section>
</article>
