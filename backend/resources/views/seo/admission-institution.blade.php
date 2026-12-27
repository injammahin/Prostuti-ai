<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.5rem] leading-snug font-extrabold md:text-[2rem]">{{ $inst['name_bn'] }} ভর্তি প্রশ্ন ও সমাধান</h1>
    <p class="mt-1 text-muted-foreground" lang="en">{{ $inst['name_en'] }} admission question bank</p>
    <p class="mt-3 leading-relaxed">{{ $inst['name_bn'] }} ভর্তি পরীক্ষার প্রতিটি ইউনিটের বিগত বছরের প্রশ্ন, সঠিক উত্তর ও ব্যাখ্যা। ইউনিট বেছে নিয়ে সেশন অনুযায়ী প্রশ্ন দেখুন ও ফ্রি অনুশীলন করুন।</p>
    @if ($note)<p class="mt-3 rounded-xl border bg-secondary/50 p-4 text-sm">{{ $note }}</p>@endif

    <h2 class="mt-8 text-xl font-bold">ইউনিটসমূহ</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach ($units as $unit)
            <a href="{{ $path }}/{{ $unit['slug'] ?: $unit['code'] }}" class="card block p-5">
                <h3 class="font-bold text-primary">{{ $unit['name_bn'] }}</h3>
                <p class="text-sm text-muted-foreground" lang="en">{{ $unit['name_en'] }}</p>
                @if ($unit['questions_count'])<p class="mt-2 text-sm">{{ \App\Services\Bangla::digits($unit['questions_count']) }}টি প্রশ্ন · {{ \App\Services\Bangla::digits($unit['published_sets_count']) }}টি সেশন</p>@endif
            </a>
        @endforeach
    </div>

    @if ($inst['official_url'])
        <p class="mt-6 text-sm">অফিসিয়াল ওয়েবসাইট: <a href="{{ $inst['official_url'] }}" rel="nofollow noopener" class="text-primary break-all">{{ $inst['official_url'] }}</a></p>
    @endif

    @if (! empty($notices))
        <h2 class="mt-10 text-xl font-bold">{{ $inst['name_bn'] }} ভর্তি বিজ্ঞপ্তি</h2>
        <ul class="mt-3 space-y-2">
            @foreach ($notices as $notice)
                <li><a href="/notices/{{ $notice['slug'] }}" class="text-primary">{{ $notice['title_bn'] ?: $notice['title'] }}</a></li>
            @endforeach
        </ul>
    @endif
    @if ($guides->isNotEmpty())
        <h2 class="mt-10 text-xl font-bold">{{ $inst['name_bn'] }} ভর্তি নিয়ে লেখা</h2>
        <ul class="mt-3 space-y-2">@foreach ($guides as $guide)<li><a href="{{ $guide->path() }}" class="text-primary" lang="{{ $guide->lang }}">{{ $guide->title }}</a></li>@endforeach</ul>
    @endif
    @if ($faq)@include('seo.partials.faq')@endif
    <p class="mt-8"><a href="/admission" class="font-semibold text-primary">সব বিশ্ববিদ্যালয়ের ভর্তি প্রশ্ন →</a></p>
</div>
