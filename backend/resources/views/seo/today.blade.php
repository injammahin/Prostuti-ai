@php use App\Services\Bangla; @endphp
<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    <section class="hero rounded-3xl px-6 py-9 text-center md:px-10 md:py-12">
        <p class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-bold">প্রতিদিন হালনাগাদ · বাংলাদেশ সময়</p>
        <h1 class="mt-4 text-[1.9rem] leading-tight font-extrabold md:text-[2.7rem]">আজকের তারিখ</h1>
        <p class="mt-2 text-xl font-semibold md:text-2xl">{{ $gregorian }}</p>
        <p class="mt-1 text-white/85">{{ $bangla['text'] }} বঙ্গাব্দ @if ($hijri)· {{ $hijri['text'] }}@endif</p>
    </section>

    <div class="mt-5 grid gap-4 md:grid-cols-3">
        <div class="card relative overflow-hidden p-6">
            <span class="absolute top-4 right-4 rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-bold text-primary">ইংরেজি</span>
            <p class="text-sm text-muted-foreground">খ্রিস্টাব্দ (Gregorian)</p>
            <p class="mt-3 text-5xl font-extrabold text-primary">{{ Bangla::digits($today->day) }}</p>
            <p class="mt-2 text-lg font-bold">{{ \App\Services\Calendars::MONTHS[$today->month - 1] }} {{ Bangla::digits($today->year) }}</p>
            <p class="text-sm text-muted-foreground" lang="en">{{ $today->format('l, j F Y') }}</p>
        </div>
        <div class="card relative overflow-hidden p-6">
            <span class="absolute top-4 right-4 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">বাংলা</span>
            <p class="text-sm text-muted-foreground">বঙ্গাব্দ</p>
            <p class="mt-3 text-5xl font-extrabold text-emerald-700">{{ Bangla::digits($bangla['day']) }}</p>
            <p class="mt-2 text-lg font-bold">{{ \App\Services\Calendars::BANGLA_MONTHS[$bangla['month']] }} {{ Bangla::digits($bangla['year']) }}</p>
            <p class="text-sm text-muted-foreground">ঋতু: {{ $bangla['season'] }}কাল · {{ \App\Services\Calendars::WEEKDAYS[$today->dayOfWeek] }}</p>
        </div>
        <div class="card relative overflow-hidden p-6">
            <span class="absolute top-4 right-4 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">আরবি</span>
            <p class="text-sm text-muted-foreground">হিজরি সন</p>
            @if ($hijri)
                <p class="mt-3 text-5xl font-extrabold text-amber-700">{{ Bangla::digits($hijri['day']) }}</p>
                <p class="mt-2 text-lg font-bold">{{ \App\Services\Calendars::HIJRI_MONTHS[$hijri['month']] }} {{ Bangla::digits($hijri['year']) }}</p>
                <p class="text-lg text-muted-foreground" lang="ar" dir="rtl">{{ $hijri['arabic'] }}</p>
            @else
                <p class="mt-3 text-muted-foreground">হিজরি তারিখ এই মুহূর্তে দেখানো যাচ্ছে না।</p>
            @endif
        </div>
    </div>
    <p class="mt-3 text-xs leading-relaxed text-muted-foreground">বাংলা তারিখ বাংলা একাডেমির সংশোধিত বঙ্গাব্দ (২০১৯) অনুযায়ী, যাতে ১৪ এপ্রিল পহেলা বৈশাখ। হিজরি তারিখ বাংলাদেশে চাঁদ দেখার ওপর নির্ভর করে, তাই এক দিন আগে-পরে হতে পারে।</p>

    @if ($next)
        <a href="/holidays-2027" class="card mt-8 flex items-center gap-4 border-l-4 border-l-rose-500 p-5 transition hover:shadow-md">
            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-rose-50 text-2xl" aria-hidden="true">🏖️</span>
            <span class="min-w-0 flex-1"><span class="block text-sm text-muted-foreground">পরের সরকারি ছুটি</span><span class="block text-lg font-bold">{{ $next['bn'] }}</span><span class="block text-sm text-muted-foreground">{{ $next['day_bn'] }} {{ Bangla::digits($next['carbon']->year) }}, {{ $next['weekday'] }} · {{ ($left = (int) $today->diffInDays($next['carbon'])) === 0 ? 'আজই' : 'আর '.Bangla::digits($left).' দিন' }}</span></span>
            <span class="font-semibold text-primary">সব ছুটি →</span>
        </a>
    @endif

    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">আগামী ৭ দিনের তারিখ</h2>
    <div class="card mt-4 overflow-x-auto p-0">
        <table class="w-full min-w-[560px] text-left">
            <thead class="bg-muted/60 text-sm text-muted-foreground"><tr><th class="px-4 py-3">ইংরেজি</th><th class="px-4 py-3">বাংলা</th><th class="px-4 py-3">হিজরি</th></tr></thead>
            <tbody class="divide-y divide-border/70">
                @foreach ($week as $day)
                    <tr><td class="px-4 py-3 font-semibold">{{ $day['gregorian'] }}</td><td class="px-4 py-3">{{ $day['bangla'] }}</td><td class="px-4 py-3">{{ $day['hijri'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <section class="mt-12 grid gap-4 md:grid-cols-2">
        <div class="card p-6">
            <h2 class="text-lg font-extrabold">বাংলা মাস ও ঋতু</h2>
            <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-sm">
                @foreach (\App\Services\Calendars::BANGLA_MONTHS as $index => $month)
                    <li @class(['flex justify-between rounded-md px-2 py-1', 'bg-emerald-50 font-bold text-emerald-800' => $index === $bangla['month']])><span>{{ $month }}</span><span class="text-muted-foreground">{{ \App\Services\Calendars::SEASONS[intdiv($index, 2)] }}</span></li>
                @endforeach
            </ul>
        </div>
        <div class="card p-6">
            <h2 class="text-lg font-extrabold">হিজরি মাস</h2>
            <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-sm">
                @foreach (\App\Services\Calendars::HIJRI_MONTHS as $index => $month)
                    <li @class(['rounded-md px-2 py-1', 'bg-amber-50 font-bold text-amber-800' => $hijri && $index === $hijri['month']])>{{ Bangla::digits($index + 1) }}. {{ $month }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    @include('seo.partials.signin', ['topic' => 'সরকারি চাকরির পরীক্ষা', 'class' => 'mt-8'])
    @include('seo.partials.faq')
    @include('seo.partials.more-tools', ['current' => '/ajker-tarikh'])
</div>
