@php
    use App\Services\Bangla;

    $yearBn = Bangla::digits($year);
    $weekdays = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি'];
    $now = \App\Services\Calendars::today();
    $gradients = ['from-sky-500 to-blue-700', 'from-rose-500 to-pink-600', 'from-amber-400 to-orange-600', 'from-red-500 to-rose-700', 'from-emerald-500 to-teal-700', 'from-cyan-500 to-sky-700', 'from-indigo-500 to-blue-800', 'from-teal-500 to-emerald-700', 'from-violet-500 to-purple-700', 'from-orange-400 to-amber-700', 'from-fuchsia-500 to-pink-700', 'from-blue-600 to-indigo-800'];
    $holidayTotal = $months->sum(fn ($month) => $month['holidays']->count());
@endphp
<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    {{-- Hero --}}
    <section class="relative isolate overflow-hidden rounded-[28px] bg-[#0a1a33] px-6 py-10 text-white shadow-[0_30px_60px_-30px_rgba(10,26,51,.8)] md:px-12 md:py-14">
        <div class="absolute -top-24 -left-20 -z-10 size-80 rounded-full bg-sky-500/35 blur-3xl" aria-hidden="true"></div>
        <div class="absolute -right-16 -bottom-28 -z-10 size-96 rounded-full bg-fuchsia-500/25 blur-3xl" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(rgba(255,255,255,.05)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.05)_1px,transparent_1px)] [background-size:36px_36px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]" aria-hidden="true"></div>
        <div class="grid items-center gap-10 md:grid-cols-[1.2fr_1fr]">
            <div>
                <p class="inline-flex rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-bold backdrop-blur">ইংরেজি · বাংলা তারিখ · সরকারি ছুটি</p>
                <h1 class="mt-5 text-[2.2rem] leading-tight font-extrabold md:text-[3.1rem]"><span class="bg-gradient-to-r from-amber-200 to-rose-300 bg-clip-text text-transparent">{{ $yearBn }}</span> সালের ক্যালেন্ডার</h1>
                <p class="mt-2 text-lg font-semibold text-white/80" lang="en">Bangladesh Calendar {{ $year }} with holidays</p>
                <p class="mt-4 max-w-xl leading-relaxed text-white/85">১২ মাসের প্রতিটি দিনের সঙ্গে বাংলা তারিখ (বঙ্গাব্দ) এবং সব সরকারি ছুটি রঙ দিয়ে চিহ্নিত। ছুটির দিনে কার্সর রাখলে বা ট্যাপ করলে উপলক্ষ দেখবেন।</p>
                <div class="mt-6 flex flex-wrap gap-2 text-sm">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 font-semibold backdrop-blur"><span class="size-3 rounded-full bg-gradient-to-br from-rose-400 to-pink-600"></span> সরকারি ছুটি</span>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 font-semibold backdrop-blur"><span class="size-3 rounded-full bg-sky-300"></span> শুক্র ও শনিবার</span>
                    <a href="/holidays-{{ $year }}" class="inline-flex items-center rounded-full bg-gradient-to-r from-amber-300 to-orange-400 px-4 py-1.5 font-bold text-[#0a1a33] shadow-lg transition hover:-translate-y-0.5">ছুটির পূর্ণ তালিকা →</a>
                </div>
            </div>
            {{-- Months at a glance --}}
            <nav class="grid grid-cols-4 gap-2" aria-label="মাস">
                @foreach ($months as $index => $month)
                    <a href="#month-{{ $index + 1 }}" class="group relative overflow-hidden rounded-xl border border-white/15 bg-white/10 px-2 py-2.5 text-center backdrop-blur transition hover:-translate-y-0.5 hover:bg-white/20">
                        <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $gradients[$index] }}" aria-hidden="true"></span>
                        <span class="block text-sm font-extrabold">{{ $month['name'] }}</span>
                        <span class="block text-[11px] text-white/70">{{ $month['holidays']->count() ? Bangla::digits($month['holidays']->count()).'টি ছুটি' : 'ছুটি নেই' }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </section>

    <ul class="relative z-10 -mt-6 grid grid-cols-3 gap-3 px-2 md:px-6">
        @foreach ([['১২', 'মাস', 'from-sky-500 to-blue-700'], [Bangla::digits($months->sum(fn ($month) => $month['days']->count())), 'দিন', 'from-emerald-400 to-teal-700'], [Bangla::digits($holidayTotal), 'সরকারি ছুটি', 'from-rose-500 to-pink-600']] as [$value, $label, $gradient])
            <li class="relative overflow-hidden rounded-2xl border border-white/70 bg-white/90 p-4 text-center shadow-[0_1px_0_rgba(255,255,255,.8)_inset,0_18px_40px_-22px_rgba(10,26,51,.45)] backdrop-blur dark:border-border dark:bg-card">
                <span class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r {{ $gradient }}" aria-hidden="true"></span>
                <strong class="block bg-gradient-to-br {{ $gradient }} bg-clip-text text-3xl font-black text-transparent md:text-4xl">{{ $value }}</strong>
                <span class="text-sm font-semibold text-muted-foreground">{{ $label }}</span>
            </li>
        @endforeach
    </ul>

    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($months as $index => $month)
            @php $isCurrent = $now->year === $year && $now->month === $index + 1; @endphp
            <section id="month-{{ $index + 1 }}" @class(['scroll-mt-24 rounded-2xl border bg-card shadow-[0_16px_36px_-24px_rgba(10,26,51,.55)] transition hover:-translate-y-0.5', 'ring-2 ring-amber-400' => $isCurrent]) aria-label="{{ $month['name'] }} {{ $yearBn }}">
                <header class="relative overflow-hidden rounded-t-2xl bg-gradient-to-r {{ $gradients[$index] }} px-4 py-3 text-white">
                    <span class="absolute -top-3 -right-1 text-6xl leading-none font-black opacity-15" aria-hidden="true">{{ Bangla::digits($index + 1) }}</span>
                    <h2 class="relative text-lg font-extrabold">{{ $month['name'] }} <span class="text-sm font-semibold text-white/80" lang="en">{{ $month['english'] }} {{ $year }}</span></h2>
                    <p class="relative text-xs font-semibold text-white/85">{{ $month['bangla'] }}</p>
                </header>
                <div class="grid grid-cols-7 gap-1 p-3 text-center">
                    @foreach ($weekdays as $dayIndex => $weekday)
                        <span @class(['pb-1 text-[0.7rem] font-bold', 'text-rose-600' => $dayIndex >= 5, 'text-muted-foreground' => $dayIndex < 5])>{{ $weekday }}</span>
                    @endforeach
                    @for ($blank = 0; $blank < $month['offset']; $blank++)
                        <span></span>
                    @endfor
                    @foreach ($month['days'] as $day)
                        @php $isToday = $isCurrent && $now->day === $day['day']; @endphp
                        <span @if ($day['holiday']) tabindex="0" aria-label="{{ Bangla::digits($day['day']) }} {{ $month['name'] }}: {{ $day['holiday'] }}" @endif @class([
                            'group/day relative flex aspect-square flex-col items-center justify-center rounded-lg leading-none transition outline-none',
                            'cursor-help hover:z-20 hover:scale-110 focus:z-20 focus:scale-110' => $day['holiday'],
                            'bg-gradient-to-br from-rose-400 to-pink-600 font-bold text-white shadow-[0_6px_14px_-6px_rgba(225,29,72,.7)]' => $day['holiday'],
                            'bg-sky-50 text-sky-900 dark:bg-sky-950 dark:text-sky-100' => ! $day['holiday'] && $day['weekday'] >= 5,
                            'hover:bg-muted' => ! $day['holiday'] && $day['weekday'] < 5,
                            'ring-2 ring-amber-400 ring-offset-1' => $isToday,
                        ])>
                            <span class="text-[0.95rem] font-semibold">{{ Bangla::digits($day['day']) }}</span>
                            <span @class(['mt-0.5 max-w-full truncate px-0.5 text-[0.6rem]', 'text-white/85' => $day['holiday'], 'font-bold text-primary' => ! $day['holiday'] && $day['banglaMonth'], 'text-muted-foreground' => ! $day['holiday'] && ! $day['banglaMonth']])>{{ $day['banglaMonth'] ?? Bangla::digits($day['bangla']) }}</span>
                            @if ($day['holiday'])
                                <span class="pointer-events-none absolute bottom-full left-1/2 z-30 mb-2 w-max max-w-[12rem] -translate-x-1/2 translate-y-1 rounded-lg bg-[#0a1a33] px-2.5 py-1.5 text-[11px] leading-snug font-semibold whitespace-normal text-white opacity-0 shadow-xl transition group-hover/day:translate-y-0 group-hover/day:opacity-100 group-focus/day:translate-y-0 group-focus/day:opacity-100" role="tooltip">{{ $day['holiday'] }}<span class="absolute top-full left-1/2 -translate-x-1/2 border-4 border-transparent border-t-[#0a1a33]" aria-hidden="true"></span></span>
                            @endif
                        </span>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-muted-foreground">প্রতিটি ঘরের ছোট সংখ্যাটি বাংলা তারিখ; বাংলা মাসের প্রথম দিনে মাসের নাম দেখানো হয়েছে। বাংলা তারিখ বাংলা একাডেমির সংশোধিত বঙ্গাব্দ (২০১৯) অনুযায়ী। শুক্র ও শনিবার সাপ্তাহিক ছুটি।</p>

    @include('seo.partials.signin', ['topic' => 'সরকারি চাকরির পরীক্ষা', 'class' => 'mt-8'])
    @include('seo.partials.more-tools', ['current' => '/calendar-2027'])
</div>
