<article class="bn mx-auto max-w-3xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.4rem] leading-snug font-bold md:text-[1.85rem]">সাপ্তাহিক সাম্প্রতিক বিষয়াবলি: {{ $label }}</h1>
    @include('seo.partials.updated')
    <p class="mt-3 leading-relaxed">{{ $label }} সপ্তাহের জাতীয় ও আন্তর্জাতিক সাম্প্রতিক বিষয়াবলি, প্রশ্নোত্তর ও সংক্ষিপ্ত ব্যাখ্যাসহ। প্রতিটি প্রশ্নে ক্লিক করলে বিস্তারিত ও সূত্র পাবেন।</p>
    <nav class="mt-4 flex flex-wrap gap-2 text-sm">
        @foreach (\App\Models\CurrentAffair::SCOPES as $scope => $scopeLabel)
            @if ($items[$scope]->isNotEmpty())<a href="#{{ $scope }}" class="rounded-full border px-3 py-1 font-semibold">{{ $scopeLabel }} ({{ \App\Services\Bangla::digits($items[$scope]->count()) }})</a>@endif
        @endforeach
    </nav>

    @foreach (\App\Models\CurrentAffair::SCOPES as $scope => $scopeLabel)
        @if ($items[$scope]->isNotEmpty())
            <h2 id="{{ $scope }}" class="mt-7 text-xl font-bold">{{ $scopeLabel }} সাম্প্রতিক বিষয়াবলি</h2>
            <ol class="mt-3 space-y-3">
                @foreach ($items[$scope] as $item)
                    @include('seo.partials.current-affair', ['number' => \App\Services\Bangla::digits($loop->iteration)])
                @endforeach
            </ol>
        @endif
    @endforeach

    @php $others = $weeks->where('week', '!=', $week)->take(6); @endphp
    @if ($others->isNotEmpty())
        <h2 class="mt-8 text-lg font-bold">অন্য সপ্তাহের সাম্প্রতিক বিষয়াবলি</h2>
        <ul class="mt-3 space-y-2">@foreach ($others as $other)<li><a href="{{ $other['path'] }}" class="text-primary">{{ $other['label'] }}</a></li>@endforeach</ul>
    @endif
    <p class="mt-6"><a href="{{ \App\Services\CurrentAffairPages::HUB }}" class="font-semibold text-primary">সব সাম্প্রতিক বিষয়াবলি →</a></p>
</article>
