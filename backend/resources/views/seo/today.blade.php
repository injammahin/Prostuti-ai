@php
    use App\Services\Bangla;
    use App\Services\Calendars;
    $weekday = Calendars::WEEKDAYS[$today->dayOfWeek];
    $seasonIcons = ['☀️', '🌧️', '🌾', '🍂', '❄️', '🌸'];
    $seasonIndex = intdiv($bangla['month'], 2);
@endphp
<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    {{-- Hero --}}
    <section class="relative isolate overflow-hidden rounded-[28px] bg-[#0a1a33] px-6 py-10 text-white shadow-[0_30px_60px_-30px_rgba(10,26,51,.8)] md:px-12 md:py-14">
        <div class="absolute -top-24 -left-20 -z-10 size-80 rounded-full bg-sky-500/35 blur-3xl" aria-hidden="true"></div>
        <div class="absolute -right-16 -bottom-28 -z-10 size-96 rounded-full bg-indigo-500/35 blur-3xl" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(rgba(255,255,255,.05)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.05)_1px,transparent_1px)] [background-size:36px_36px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]" aria-hidden="true"></div>

        <div class="grid items-center gap-10 md:grid-cols-[1.25fr_1fr]">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold backdrop-blur">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-emerald-400"></span></span>
                    প্রতিদিন হালনাগাদ · বাংলাদেশ সময়
                </p>
                <h1 class="mt-5 text-[2.2rem] leading-tight font-extrabold md:text-[3.2rem]">আজকের তারিখ</h1>
                <p class="mt-3 bg-gradient-to-r from-white to-sky-200 bg-clip-text text-2xl font-extrabold text-transparent md:text-3xl">{{ $gregorian }}</p>
                <div class="mt-5 flex flex-wrap gap-2 text-sm">
                    <span class="rounded-full border border-emerald-300/30 bg-emerald-400/15 px-3 py-1.5 font-semibold text-emerald-100">📆 {{ $bangla['text'] }} বঙ্গাব্দ</span>
                    @if ($hijri)<span class="rounded-full border border-amber-300/30 bg-amber-400/15 px-3 py-1.5 font-semibold text-amber-100">🌙 {{ $hijri['text'] }}</span>@endif
                    <span class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 font-semibold">{{ $seasonIcons[$seasonIndex] ?? '' }} {{ $bangla['season'] }}কাল</span>
                </div>
            </div>

            {{-- Tear-off calendar --}}
            <div class="relative mx-auto w-full max-w-[17rem] [perspective:900px]">
                <div class="absolute inset-x-6 -bottom-3 h-full rounded-[22px] bg-white/10" aria-hidden="true"></div>
                <div class="relative overflow-hidden rounded-[22px] bg-white text-[#0a1a33] shadow-[0_25px_50px_-20px_rgba(0,0,0,.6)] [transform:rotateX(6deg)]">
                    <div class="relative bg-gradient-to-r from-rose-500 to-orange-400 px-5 pt-6 pb-3 text-center text-white">
                        <span class="absolute top-2 left-10 size-3 rounded-full bg-[#0a1a33]/80 shadow-inner" aria-hidden="true"></span>
                        <span class="absolute top-2 right-10 size-3 rounded-full bg-[#0a1a33]/80 shadow-inner" aria-hidden="true"></span>
                        <p class="text-lg font-extrabold tracking-wide">{{ Calendars::MONTHS[$today->month - 1] }} {{ Bangla::digits($today->year) }}</p>
                    </div>
                    <div class="px-5 pt-2 pb-5 text-center">
                        <p class="bg-gradient-to-b from-[#0a1a33] to-[#2f5d9e] bg-clip-text text-[6.5rem] leading-none font-black text-transparent">{{ Bangla::digits($today->day) }}</p>
                        <p class="mt-1 text-xl font-extrabold">{{ $weekday }}</p>
                        <p class="mt-1 text-sm text-slate-500" lang="en">{{ $today->format('l, j F Y') }}</p>
                    </div>
                    <div class="border-t border-dashed border-slate-200 bg-slate-50 px-5 py-2.5 text-center text-xs font-semibold text-slate-600">{{ $bangla['text'] }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Three calendars --}}
    @php
        $cards = [
            ['label' => 'খ্রিস্টাব্দ', 'tag' => 'ইংরেজি', 'day' => $today->day, 'title' => Calendars::MONTHS[$today->month - 1].' '.Bangla::digits($today->year), 'sub' => $today->format('l, j F Y'), 'subLang' => 'en', 'from' => 'from-sky-500', 'to' => 'to-blue-700', 'tint' => 'bg-sky-50', 'text' => 'text-blue-700', 'icon' => '📅'],
            ['label' => 'বঙ্গাব্দ', 'tag' => 'বাংলা', 'day' => $bangla['day'], 'title' => Calendars::BANGLA_MONTHS[$bangla['month']].' '.Bangla::digits($bangla['year']), 'sub' => "ঋতু: {$bangla['season']}কাল · {$weekday}", 'subLang' => 'bn', 'from' => 'from-emerald-400', 'to' => 'to-teal-700', 'tint' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'icon' => '🌾'],
        ];
        if ($hijri) {
            $cards[] = ['label' => 'হিজরি সন', 'tag' => 'আরবি', 'day' => $hijri['day'], 'title' => Calendars::HIJRI_MONTHS[$hijri['month']].' '.Bangla::digits($hijri['year']), 'sub' => $hijri['arabic'], 'subLang' => 'ar', 'from' => 'from-amber-400', 'to' => 'to-orange-600', 'tint' => 'bg-amber-50', 'text' => 'text-amber-700', 'icon' => '🌙'];
        }
    @endphp
    <div class="relative z-10 -mt-6 grid gap-4 px-2 md:grid-cols-3 md:px-6">
        @foreach ($cards as $card)
            <div class="group relative overflow-hidden rounded-2xl border border-white/70 bg-white/90 p-6 shadow-[0_1px_0_rgba(255,255,255,.8)_inset,0_18px_40px_-22px_rgba(10,26,51,.45)] backdrop-blur transition duration-300 hover:-translate-y-1 dark:border-border dark:bg-card">
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r {{ $card['from'] }} {{ $card['to'] }}" aria-hidden="true"></div>
                <div class="absolute -top-10 -right-10 size-32 rounded-full {{ $card['tint'] }} opacity-70 transition group-hover:scale-110 dark:opacity-10" aria-hidden="true"></div>
                <div class="relative flex items-center justify-between">
                    <p class="text-sm font-semibold text-muted-foreground">{{ $card['icon'] }} {{ $card['label'] }}</p>
                    <span class="rounded-full {{ $card['tint'] }} px-2.5 py-0.5 text-xs font-bold {{ $card['text'] }}">{{ $card['tag'] }}</span>
                </div>
                <p class="relative mt-3 bg-gradient-to-br {{ $card['from'] }} {{ $card['to'] }} bg-clip-text text-6xl leading-none font-black text-transparent">{{ Bangla::digits($card['day']) }}</p>
                <p class="relative mt-3 text-lg font-extrabold">{{ $card['title'] }}</p>
                <p class="relative text-sm text-muted-foreground" lang="{{ $card['subLang'] }}" @if ($card['subLang'] === 'ar') dir="rtl" @endif>{{ $card['sub'] }}</p>
            </div>
        @endforeach
    </div>
    <p class="mt-4 text-xs leading-relaxed text-muted-foreground">বাংলা তারিখ বাংলা একাডেমির সংশোধিত বঙ্গাব্দ (২০১৯) অনুযায়ী, যাতে ১৪ এপ্রিল পহেলা বৈশাখ। হিজরি তারিখ বাংলাদেশে চাঁদ দেখার ওপর নির্ভর করে, তাই এক দিন আগে-পরে হতে পারে।</p>

    {{-- Next holiday --}}
    @if ($next)
        @php $left = (int) $today->diffInDays($next['carbon']); @endphp
        <a href="/holidays-2027" class="group relative mt-8 flex items-center gap-5 overflow-hidden rounded-2xl bg-gradient-to-r from-rose-500 via-pink-500 to-orange-400 p-5 text-white shadow-[0_20px_40px_-22px_rgba(225,29,72,.8)] transition hover:-translate-y-0.5 md:p-6">
            <span class="absolute -right-6 -bottom-10 text-[8rem] leading-none opacity-15" aria-hidden="true">🏖️</span>
            <span class="grid size-20 shrink-0 place-items-center rounded-2xl border border-white/30 bg-white/20 text-center shadow-[inset_0_1px_0_rgba(255,255,255,.4)] backdrop-blur">
                <span><span class="block text-3xl leading-none font-black">{{ $left === 0 ? 'আজ' : Bangla::digits($left) }}</span><span class="block text-xs font-semibold">{{ $left === 0 ? 'ছুটি' : 'দিন বাকি' }}</span></span>
            </span>
            <span class="relative min-w-0 flex-1">
                <span class="block text-sm font-semibold text-white/85">পরের সরকারি ছুটি</span>
                <span class="block text-xl font-extrabold md:text-2xl">{{ $next['bn'] }}</span>
                <span class="block text-sm text-white/90">{{ $next['day_bn'] }} {{ Bangla::digits($next['carbon']->year) }}, {{ $next['weekday'] }}</span>
            </span>
            <span class="relative hidden rounded-full bg-white px-4 py-2 text-sm font-bold text-rose-600 shadow transition group-hover:translate-x-0.5 sm:inline-block">সব ছুটি →</span>
        </a>
    @endif

    {{-- Next 7 days --}}
    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">আগামী ৭ দিনের তারিখ</h2>
    <ol class="mt-4 flex snap-x gap-3 overflow-x-auto pb-3">
        @foreach ($week as $day)
            <li class="w-40 shrink-0 snap-start overflow-hidden rounded-2xl border bg-card shadow-[0_12px_28px_-20px_rgba(10,26,51,.5)]">
                <div @class(['px-4 py-2 text-sm font-bold text-white', 'bg-gradient-to-r from-rose-500 to-orange-400' => $day['date']->isFriday(), 'bg-gradient-to-r from-[#1d6fb8] to-[#0a1a33]' => ! $day['date']->isFriday()])>{{ Calendars::WEEKDAYS[$day['date']->dayOfWeek] }}</div>
                <div class="px-4 py-3">
                    <p class="text-3xl leading-none font-black">{{ Bangla::digits($day['date']->day) }} <span class="text-sm font-bold text-muted-foreground">{{ Calendars::MONTHS[$day['date']->month - 1] }}</span></p>
                    <p class="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-400">{{ $day['bangla'] }}</p>
                    @if ($day['hijri'])<p class="mt-0.5 text-xs font-semibold text-amber-700 dark:text-amber-400">{{ $day['hijri'] }}</p>@endif
                </div>
            </li>
        @endforeach
    </ol>

    {{-- Months --}}
    <section class="mt-10 grid gap-4 md:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border bg-card shadow-[0_12px_28px_-22px_rgba(10,26,51,.5)]">
            <h2 class="bg-gradient-to-r from-emerald-500 to-teal-700 px-6 py-3 text-lg font-extrabold text-white">🌾 বাংলা মাস ও ঋতু</h2>
            <ul class="grid grid-cols-2 gap-2 p-4 text-sm">
                @foreach (Calendars::BANGLA_MONTHS as $index => $month)
                    <li @class(['flex items-center justify-between rounded-xl border px-3 py-2', 'border-emerald-400 bg-emerald-50 font-bold text-emerald-800 shadow-sm dark:bg-emerald-950 dark:text-emerald-200' => $index === $bangla['month'], 'border-transparent bg-muted/40' => $index !== $bangla['month']])><span>{{ $month }}</span><span class="text-xs text-muted-foreground">{{ $seasonIcons[intdiv($index, 2)] }} {{ Calendars::SEASONS[intdiv($index, 2)] }}</span></li>
                @endforeach
            </ul>
        </div>
        <div class="overflow-hidden rounded-2xl border bg-card shadow-[0_12px_28px_-22px_rgba(10,26,51,.5)]">
            <h2 class="bg-gradient-to-r from-amber-400 to-orange-600 px-6 py-3 text-lg font-extrabold text-white">🌙 হিজরি মাস</h2>
            <ul class="grid grid-cols-2 gap-2 p-4 text-sm">
                @foreach (Calendars::HIJRI_MONTHS as $index => $month)
                    <li @class(['flex items-center gap-2 rounded-xl border px-3 py-2', 'border-amber-400 bg-amber-50 font-bold text-amber-800 shadow-sm dark:bg-amber-950 dark:text-amber-200' => $hijri && $index === $hijri['month'], 'border-transparent bg-muted/40' => ! ($hijri && $index === $hijri['month'])])><span class="grid size-6 shrink-0 place-items-center rounded-full bg-white text-xs font-bold text-amber-700 shadow-sm dark:bg-card">{{ Bangla::digits($index + 1) }}</span>{{ $month }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    @include('seo.partials.signin', ['topic' => 'সরকারি চাকরির পরীক্ষা', 'class' => 'mt-8'])
    @include('seo.partials.faq')
    @include('seo.partials.more-tools', ['current' => '/ajker-tarikh'])
</div>
