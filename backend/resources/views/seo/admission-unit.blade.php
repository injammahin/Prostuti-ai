<div class="bn mx-auto max-w-4xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.5rem] leading-snug font-extrabold md:text-[2rem]">{{ $inst['name_bn'] }} {{ $unit['name_bn'] }} ভর্তি প্রশ্ন সমাধান</h1>
    <p class="mt-1 text-muted-foreground" lang="en">{{ $inst['name_en'] }}, {{ $unit['name_en'] }}: previous admission questions</p>
    <p class="mt-3 leading-relaxed">{{ $inst['name_bn'] }} {{ $unit['name_bn'] }} ভর্তি পরীক্ষার বিগত বছরের প্রশ্ন, সঠিক উত্তর ও ব্যাখ্যা। সেশন বেছে নিয়ে আসল প্রশ্নপত্রের মতো প্রশ্ন দেখুন, তারপর ফ্রি অনুশীলন করুন।</p>
    @if ($unit['note'])<p class="mt-3 rounded-xl border bg-secondary/50 p-4 text-sm">{{ $unit['note'] }}</p>@endif

    <h2 class="mt-8 text-xl font-bold">সেশন অনুযায়ী প্রশ্ন</h2>
    @if ($sessions->isEmpty())
        <p class="mt-3 text-muted-foreground">এই ইউনিটের প্রশ্ন শীঘ্রই যোগ করা হবে।</p>
    @else
        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($sessions as $session)
                <li class="card p-4">
                    <a href="{{ $path }}/{{ $session['session'] }}" class="font-bold text-primary">{{ $unit['name_bn'] }} প্রশ্ন সমাধান {{ $session['session'] }}</a>
                    <p class="mt-1 text-sm text-muted-foreground">
                        @if ($session['questions_count']){{ \App\Services\Bangla::digits($session['questions_count']) }}টি প্রশ্ন@else প্রশ্ন শীঘ্রই আসছে@endif
                        @if ($session['total_marks']) · পূর্ণমান {{ \App\Services\Bangla::digits($session['total_marks']) }}@endif
                        @if ($session['duration_min']) · সময় {{ \App\Services\Bangla::digits($session['duration_min']) }} মিনিট@endif
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($guides->isNotEmpty())
        <h2 class="mt-10 text-xl font-bold">{{ $inst['name_bn'] }} ভর্তি নিয়ে লেখা</h2>
        <ul class="mt-3 space-y-2">@foreach ($guides as $guide)<li><a href="{{ $guide->path() }}" class="text-primary" lang="{{ $guide->lang }}">{{ $guide->title }}</a></li>@endforeach</ul>
    @endif
    @if ($faq)@include('seo.partials.faq')@endif
    <p class="mt-8"><a href="/admission/{{ $inst['code'] }}" class="font-semibold text-primary">{{ $inst['name_bn'] }}-এর সব ইউনিট →</a></p>
</div>
