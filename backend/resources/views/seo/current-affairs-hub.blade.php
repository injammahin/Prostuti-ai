<article class="bn mx-auto max-w-3xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.45rem] leading-snug font-bold md:text-[1.9rem]">সাপ্তাহিক সাম্প্রতিক বিষয়াবলি: জাতীয় ও আন্তর্জাতিক</h1>
    @include('seo.partials.updated')
    <p class="mt-3 leading-relaxed">প্রতি রবিবার আগের সপ্তাহের (রবিবার–শনিবার) গুরুত্বপূর্ণ জাতীয় ও আন্তর্জাতিক ঘটনা প্রশ্নোত্তর আকারে, সংক্ষিপ্ত ব্যাখ্যাসহ যোগ করা হয়। বিসিএস, ব্যাংক, প্রাইমারি, এনটিআরসিএ ও বিশ্ববিদ্যালয় ভর্তি পরীক্ষার সাম্প্রতিক অংশের প্রস্তুতির জন্য। Weekly current affairs of Bangladesh and the world, in Bangla.</p>

    @if ($latest)
        <h2 class="mt-7 text-xl font-bold">এই সপ্তাহ: <a href="{{ $latest['path'] }}" class="text-primary">{{ $latest['label'] }}</a></h2>
        @foreach (\App\Models\CurrentAffair::SCOPES as $scope => $scopeLabel)
            @if ($items[$scope]->isNotEmpty())
                <h3 class="mt-5 text-lg font-bold">{{ $scopeLabel }} সাম্প্রতিক বিষয়াবলি</h3>
                <ol class="mt-3 space-y-3">
                    @foreach ($items[$scope] as $item)
                        @include('seo.partials.current-affair', ['number' => \App\Services\Bangla::digits($loop->iteration), 'withDetail' => false])
                    @endforeach
                </ol>
            @endif
        @endforeach
    @endif

    <h2 class="mt-8 text-xl font-bold">সব সপ্তাহ (Archive)</h2>
    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
        @foreach ($weeks as $week)
            <li><a href="{{ $week['path'] }}" class="card block p-4 hover:border-primary"><span class="font-semibold text-primary">{{ $week['label'] }}</span><span class="mt-1 block text-sm text-muted-foreground">জাতীয় {{ \App\Services\Bangla::digits($week['national']) }}টি · আন্তর্জাতিক {{ \App\Services\Bangla::digits($week['international']) }}টি প্রশ্ন</span></a></li>
        @endforeach
    </ul>
</article>
