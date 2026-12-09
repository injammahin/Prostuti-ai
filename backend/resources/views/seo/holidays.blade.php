@php
    use App\Services\Bangla;

    $yearBn = Bangla::digits($year);
    $types = ['general' => ['সাধারণ ছুটি', 'bg-primary/10 text-primary'], 'executive' => ['নির্বাহী আদেশে', 'bg-amber-100 text-amber-800']];
    $eids = collect(['fitr' => 'ঈদুল ফিতর', 'azha' => 'ঈদুল আজহা'])->map(function (string $name, string $key) use ($holidays): array {
        $days = $holidays->where('eid', $key)->pluck('carbon')->unique(fn ($date) => $date->toDateString())->values();
        $main = $holidays->first(fn ($holiday) => ($holiday['eid'] ?? null) === $key && $holiday['type'] === 'general');

        return ['name' => $name, 'count' => $days->count(), 'from' => $days->first(), 'to' => $days->last(), 'main' => $main];
    });
@endphp
<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    @php
        $now = \App\Services\Calendars::today();
        $left = $next ? (int) $now->diffInDays($next['carbon']) : null;
        $months = \App\Services\Calendars::MONTHS;
    @endphp

    {{-- Hero --}}
    <section class="relative isolate overflow-hidden rounded-[28px] bg-[#0a1a33] px-6 py-10 text-white shadow-[0_30px_60px_-30px_rgba(10,26,51,.8)] md:px-12 md:py-14">
        <div class="absolute -top-24 -left-20 -z-10 size-80 rounded-full bg-emerald-500/30 blur-3xl" aria-hidden="true"></div>
        <div class="absolute -right-16 -bottom-28 -z-10 size-96 rounded-full bg-rose-500/30 blur-3xl" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10 bg-[linear-gradient(rgba(255,255,255,.05)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.05)_1px,transparent_1px)] [background-size:36px_36px] [mask-image:radial-gradient(ellipse_at_center,black,transparent_75%)]" aria-hidden="true"></div>
        <div class="grid items-center gap-10 md:grid-cols-[1.3fr_1fr]">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-emerald-300/30 bg-emerald-400/15 px-3 py-1 text-xs font-bold text-emerald-100 backdrop-blur">✅ মন্ত্রিসভায় অনুমোদিত · গেজেট প্রকাশ {{ Bangla::date(\Illuminate\Support\Carbon::parse($config['gazette'])) }}</p>
                <h1 class="mt-5 text-[2.2rem] leading-tight font-extrabold md:text-[3.1rem]">সরকারি ছুটির তালিকা <span class="bg-gradient-to-r from-amber-200 to-rose-300 bg-clip-text text-transparent">{{ $yearBn }}</span></h1>
                <p class="mt-2 text-lg font-semibold text-white/80" lang="en">Bangladesh Government Holiday List {{ $year }}</p>
                <p class="mt-4 max-w-xl leading-relaxed text-white/85">{{ $yearBn }} সালের সব সরকারি ছুটি তারিখ, বার ও বাংলা তারিখসহ এক পাতায়। ঈদ, পূজা ও জাতীয় দিবসের ছুটি কবে, কয় দিন, তা দেখে আগেই পরিকল্পনা করুন।</p>
            </div>
            @if ($next)
                {{-- Next holiday ticket --}}
                <div class="relative mx-auto w-full max-w-[18rem]">
                    <div class="absolute inset-x-5 -bottom-3 h-full rounded-[22px] bg-white/10" aria-hidden="true"></div>
                    <div class="relative overflow-hidden rounded-[22px] bg-white text-[#0a1a33] shadow-[0_25px_50px_-20px_rgba(0,0,0,.6)]">
                        <div class="bg-gradient-to-r from-rose-500 to-orange-400 px-5 py-3 text-center text-sm font-extrabold text-white">🏖️ পরের সরকারি ছুটি</div>
                        <div class="px-5 pt-4 pb-5 text-center">
                            <p class="bg-gradient-to-b from-rose-500 to-orange-500 bg-clip-text text-[4.5rem] leading-none font-black text-transparent">{{ $left === 0 ? 'আজ' : Bangla::digits($left) }}</p>
                            <p class="text-sm font-bold text-slate-500">{{ $left === 0 ? 'ছুটি চলছে' : 'দিন বাকি' }}</p>
                            <p class="mt-3 text-xl font-extrabold">{{ $next['bn'] }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ $next['day_bn'] }}, {{ $next['weekday'] }}</p>
                        </div>
                        <div class="relative border-t-2 border-dashed border-slate-200 bg-slate-50 px-5 py-2.5 text-center text-xs font-semibold text-slate-600">
                            <span class="absolute top-1/2 -left-3 size-6 -translate-y-1/2 rounded-full bg-[#0a1a33]" aria-hidden="true"></span>
                            <span class="absolute top-1/2 -right-3 size-6 -translate-y-1/2 rounded-full bg-[#0a1a33]" aria-hidden="true"></span>
                            {{ $next['bangla'] }}
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Totals --}}
    <ul class="relative z-10 -mt-6 grid grid-cols-2 gap-3 px-2 md:grid-cols-4 md:px-6">
        @foreach ([[$totals['all'], 'মোট ছুটি', 'from-sky-500 to-blue-700', '📅'], [$totals['general'], 'সাধারণ ছুটি', 'from-emerald-400 to-teal-700', '🏛️'], [$totals['executive'], 'নির্বাহী আদেশে', 'from-amber-400 to-orange-600', '📜'], [$totals['all'] - $totals['weekend'], 'কার্যকর ছুটি', 'from-rose-500 to-pink-600', '✨']] as [$value, $label, $gradient, $icon])
            <li class="group relative overflow-hidden rounded-2xl border border-white/70 bg-white/90 p-5 text-center shadow-[0_1px_0_rgba(255,255,255,.8)_inset,0_18px_40px_-22px_rgba(10,26,51,.45)] backdrop-blur transition hover:-translate-y-1 dark:border-border dark:bg-card">
                <span class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r {{ $gradient }}" aria-hidden="true"></span>
                <span class="text-xl" aria-hidden="true">{{ $icon }}</span>
                <strong class="block bg-gradient-to-br {{ $gradient }} bg-clip-text text-4xl leading-tight font-black text-transparent">{{ Bangla::digits($value) }}</strong>
                <span class="text-sm font-semibold text-muted-foreground">{{ $label }} (দিন)</span>
            </li>
        @endforeach
    </ul>
    <p class="mt-3 text-center text-xs text-muted-foreground">{{ Bangla::digits($totals['weekend']) }} দিন ছুটি শুক্র বা শনিবারে পড়েছে, তাই কার্যকর ছুটি {{ Bangla::digits($totals['all'] - $totals['weekend']) }} দিন।</p>

    {{-- Eids --}}
    <div class="mt-8 grid gap-4 md:grid-cols-2">
        @foreach ($eids as $key => $eid)
            <div @class(['relative overflow-hidden rounded-2xl p-6 text-white shadow-[0_22px_44px_-24px_rgba(10,26,51,.8)]', 'bg-gradient-to-br from-emerald-500 via-teal-600 to-[#0a3a4a]' => $key === 'fitr', 'bg-gradient-to-br from-indigo-500 via-violet-600 to-[#1e1446]' => $key === 'azha'])>
                <span class="absolute -top-4 -right-2 text-[7rem] leading-none opacity-20" aria-hidden="true">🌙</span>
                <span class="absolute right-16 bottom-4 text-2xl opacity-40" aria-hidden="true">✨</span>
                <p class="text-sm font-bold text-white/85">{{ $eid['name'] }} উপলক্ষে ছুটি</p>
                <p class="mt-2 text-3xl font-black">{{ Bangla::digits($eid['from']->day) }}–{{ Bangla::digits($eid['to']->day) }} {{ $months[$eid['to']->month - 1] }}</p>
                <p class="mt-2 inline-flex rounded-full border border-white/30 bg-white/15 px-3 py-1 text-sm font-bold backdrop-blur">টানা {{ Bangla::digits($eid['count']) }} দিন ছুটি</p>
                <p class="mt-3 text-sm leading-relaxed text-white/85">{{ $eid['name'] }}: {{ $eid['main']['day_bn'] }}, {{ $eid['main']['weekday'] }} ({{ $eid['main']['bangla'] }})। চাঁদ দেখার ওপর তারিখ বদলাতে পারে।</p>
            </div>
        @endforeach
    </div>

    {{-- Full list --}}
    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">{{ $yearBn }} সালের সরকারি ছুটির পূর্ণ তালিকা</h2>
    <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
        <span class="rounded-full bg-primary/10 px-3 py-1 text-primary">সাধারণ ছুটি</span>
        <span class="rounded-full bg-amber-100 px-3 py-1 text-amber-800">নির্বাহী আদেশে</span>
        <span class="rounded-full bg-rose-100 px-3 py-1 text-rose-700">শুক্র/শনিবারে পড়েছে</span>
        <span class="rounded-full bg-muted px-3 py-1 text-muted-foreground">🌙 চাঁদ দেখার ওপর নির্ভরশীল</span>
    </div>
    <ol class="mt-4 space-y-2.5">
        @foreach ($holidays as $holiday)
            @php $isNext = $next && $holiday['carbon']->isSameDay($next['carbon']) && $holiday['bn'] === $next['bn']; $past = $holiday['carbon']->lt($now->copy()->startOfDay()); @endphp
            <li @class(['group flex items-center gap-4 rounded-2xl border bg-card p-3 pr-4 shadow-[0_10px_24px_-20px_rgba(10,26,51,.5)] transition hover:-translate-y-0.5 hover:border-primary/30 md:p-4', 'ring-2 ring-rose-400 ring-offset-2 ring-offset-background' => $isNext, 'opacity-60' => $past])>
                <span @class(['grid w-16 shrink-0 overflow-hidden rounded-xl text-center shadow-sm', 'bg-rose-50 dark:bg-rose-950' => $holiday['weekend'], 'bg-muted/60' => ! $holiday['weekend']])>
                    <span @class(['py-0.5 text-[11px] font-bold text-white', 'bg-gradient-to-r from-rose-500 to-orange-400' => $holiday['weekend'], 'bg-gradient-to-r from-[#1d6fb8] to-[#0a1a33]' => ! $holiday['weekend']])>{{ $months[$holiday['carbon']->month - 1] }}</span>
                    <span class="py-1 text-2xl leading-none font-black">{{ Bangla::digits($holiday['carbon']->day) }}</span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="font-extrabold">{{ $holiday['bn'] }}@if (! empty($holiday['moon'])) <span title="চাঁদ দেখার ওপর নির্ভরশীল" aria-label="চাঁদ দেখার ওপর নির্ভরশীল">🌙</span>@endif</span>
                        @if ($isNext)<span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white">পরের ছুটি</span>@endif
                    </span>
                    <span class="block text-xs text-muted-foreground" lang="en">{{ $holiday['en'] }}</span>
                    <span class="block text-xs text-muted-foreground">{{ $holiday['bangla'] }}@if (! empty($holiday['note'])) · {{ $holiday['note'] }}@endif</span>
                </span>
                <span class="hidden shrink-0 flex-col items-end gap-1 sm:flex">
                    <span @class(['text-sm font-bold', 'text-rose-600' => $holiday['weekend']])>{{ $holiday['weekday'] }}</span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $types[$holiday['type']][1] }}">{{ $types[$holiday['type']][0] }}</span>
                </span>
            </li>
        @endforeach
    </ol>
    <p class="mt-3 text-xs text-muted-foreground">🌙 চিহ্নিত ছুটির তারিখ চাঁদ দেখার ওপর নির্ভরশীল। লাল তারিখের ছুটি শুক্র বা শনিবারে পড়েছে। ২০ মে বুদ্ধ পূর্ণিমা (সাধারণ ছুটি) ও ঈদুল আজহার শেষ দিনের ছুটি একই দিনে।</p>

    @include('seo.partials.signin', ['topic' => 'সরকারি চাকরির পরীক্ষা', 'class' => 'mt-8'])

    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">মাস অনুযায়ী ছুটি</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($byMonth as $month => $list)
            <div class="overflow-hidden rounded-2xl border bg-card shadow-[0_12px_28px_-22px_rgba(10,26,51,.5)] transition hover:-translate-y-0.5">
                <h3 class="flex items-center justify-between bg-gradient-to-r from-[#1d6fb8] to-[#0a1a33] px-5 py-2.5 font-bold text-white">{{ \App\Services\Calendars::MONTHS[$month - 1] }} <span class="rounded-full border border-white/30 bg-white/15 px-2 py-0.5 text-xs">{{ Bangla::digits($list->count()) }} দিন</span></h3>
                <ul class="space-y-1.5 p-4 text-sm">
                    @foreach ($list as $holiday)
                        <li class="flex items-center gap-2"><span class="grid size-7 shrink-0 place-items-center rounded-lg bg-primary/10 text-xs font-bold text-primary">{{ Bangla::digits($holiday['carbon']->day) }}</span><span>{{ $holiday['bn'] }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>

    <section class="mt-12 overflow-hidden rounded-2xl border bg-card p-6 shadow-[0_12px_28px_-22px_rgba(10,26,51,.5)] md:p-8">
        <h2 class="text-xl font-extrabold">🕌 ঐচ্ছিক ছুটি</h2>
        <p class="mt-2 leading-relaxed text-muted-foreground">একজন কর্মচারী নিজ ধর্ম অনুযায়ী বছরে সর্বোচ্চ ৩ দিন ঐচ্ছিক ছুটি নিতে পারেন। ছুটি নেওয়ার আগে কর্তৃপক্ষকে জানাতে হয়।</p>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($config['optional'] as [$group, $list])
                <div class="rounded-xl border bg-gradient-to-br from-muted/60 to-transparent p-4"><dt class="font-bold">{{ $group }}</dt><dd class="mt-1 text-sm text-muted-foreground">{{ $list }}</dd></div>
            @endforeach
        </dl>
    </section>

    <section class="mt-8 rounded-2xl border border-success/30 bg-success/5 p-5">
        <h2 class="font-bold text-success-ink">তথ্যসূত্র</h2>
        <p class="mt-1 text-sm leading-relaxed text-muted-foreground">মন্ত্রিসভা ২ নভেম্বর ২০২৬ তালিকাটি অনুমোদন করে এবং জনপ্রশাসন মন্ত্রণালয় ৫ নভেম্বর গেজেট প্রকাশ করে। ছুটি পরিবর্তন হলে আমরা এই পাতা হালনাগাদ করি; চূড়ান্ত তথ্যের জন্য সরকারি প্রজ্ঞাপন দেখুন।</p>
        <ul class="mt-2 space-y-1 text-sm">
            @foreach ($config['sources'] as [$name, $url])
                <li><a href="{{ $url }}" target="_blank" rel="noopener" class="font-semibold text-primary">{{ $name }} ↗</a></li>
            @endforeach
        </ul>
    </section>

    @include('seo.partials.faq')
    <p class="mt-8 text-center"><a href="/calendar-{{ $year }}" class="inline-flex items-center gap-2 rounded-full bg-primary px-6 py-3 font-semibold text-primary-foreground">ছুটিসহ {{ $yearBn }} সালের পূর্ণ ক্যালেন্ডার দেখুন →</a></p>
    @include('seo.partials.more-tools', ['current' => '/holidays-2027'])
</div>
