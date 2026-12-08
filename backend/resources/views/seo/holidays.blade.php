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

    <section class="hero rounded-3xl px-6 py-9 md:px-10 md:py-12">
        <p class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-bold">✅ মন্ত্রিসভায় অনুমোদিত · গেজেট প্রকাশ {{ Bangla::date(\Illuminate\Support\Carbon::parse($config['gazette'])) }}</p>
        <h1 class="mt-4 text-[1.9rem] leading-tight font-extrabold md:text-[2.7rem]">সরকারি ছুটির তালিকা {{ $yearBn }}</h1>
        <p class="mt-1 text-lg font-semibold text-white/85" lang="en">Bangladesh Government Holiday List {{ $year }}</p>
        <p class="mt-4 max-w-2xl leading-relaxed text-white/90">{{ $yearBn }} সালের সব সরকারি ছুটি তারিখ, বার ও বাংলা তারিখসহ এক পাতায়। ঈদ, পূজা ও জাতীয় দিবসের ছুটি কবে, কয় দিন, তা দেখে আগেই পরিকল্পনা করুন।</p>
        @if ($next)
            <p class="mt-6 inline-flex flex-wrap items-center gap-2 rounded-2xl bg-white px-4 py-2.5 text-sm font-semibold text-foreground shadow-lg">
                <span class="rounded-full bg-primary px-2.5 py-0.5 text-xs text-primary-foreground">পরের ছুটি</span>
                {{ $next['bn'] }} · {{ $next['day_bn'] }}, {{ $next['weekday'] }}
            </p>
        @endif
    </section>

    <ul class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ([[$totals['all'], 'মোট ছুটি'], [$totals['general'], 'সাধারণ ছুটি'], [$totals['executive'], 'নির্বাহী আদেশে'], [$totals['all'] - $totals['weekend'], 'কার্যকর ছুটি']] as [$value, $label])
            <li class="card p-4 text-center"><strong class="block text-3xl font-extrabold text-primary">{{ Bangla::digits($value) }}</strong><span class="text-sm text-muted-foreground">{{ $label }} (দিন)</span></li>
        @endforeach
    </ul>
    <p class="mt-2 text-center text-xs text-muted-foreground">{{ Bangla::digits($totals['weekend']) }} দিন ছুটি শুক্র বা শনিবারে পড়েছে, তাই কার্যকর ছুটি {{ Bangla::digits($totals['all'] - $totals['weekend']) }} দিন।</p>

    <div class="mt-8 grid gap-4 md:grid-cols-2">
        @foreach ($eids as $eid)
            <div class="card relative overflow-hidden p-6">
                <span class="absolute -top-6 -right-6 text-8xl opacity-10" aria-hidden="true">🌙</span>
                <p class="text-sm font-semibold text-primary">{{ $eid['name'] }} উপলক্ষে ছুটি</p>
                <p class="mt-1 text-2xl font-extrabold">{{ Bangla::digits($eid['from']->day) }}–{{ Bangla::digits($eid['to']->day) }} {{ \App\Services\Calendars::MONTHS[$eid['to']->month - 1] }} · {{ Bangla::digits($eid['count']) }} দিন</p>
                <p class="mt-2 text-sm text-muted-foreground">{{ $eid['name'] }}: {{ $eid['main']['day_bn'] }}, {{ $eid['main']['weekday'] }} ({{ $eid['main']['bangla'] }})। চাঁদ দেখার ওপর তারিখ বদলাতে পারে।</p>
            </div>
        @endforeach
    </div>

    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">{{ $yearBn }} সালের সরকারি ছুটির পূর্ণ তালিকা</h2>
    <div class="card mt-4 overflow-x-auto p-0">
        <table class="w-full min-w-[640px] text-left text-[0.95rem]">
            <thead class="bg-muted/60 text-sm text-muted-foreground">
                <tr><th class="px-4 py-3">ক্রম</th><th class="px-4 py-3">তারিখ</th><th class="px-4 py-3">বার</th><th class="px-4 py-3">উপলক্ষ</th><th class="px-4 py-3">ধরন</th></tr>
            </thead>
            <tbody class="divide-y divide-border/70">
                @foreach ($holidays as $holiday)
                    <tr @class(['bg-rose-50/60' => $holiday['weekend']])>
                        <td class="px-4 py-3 text-muted-foreground">{{ Bangla::digits($loop->iteration) }}</td>
                        <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $holiday['day_bn'] }}<span class="block text-xs font-normal text-muted-foreground">{{ $holiday['bangla'] }}</span></td>
                        <td @class(['px-4 py-3 whitespace-nowrap', 'font-semibold text-rose-700' => $holiday['weekend']])>{{ $holiday['weekday'] }}</td>
                        <td class="px-4 py-3">{{ $holiday['bn'] }}@if (! empty($holiday['moon'])) <span title="চাঁদ দেখার ওপর নির্ভরশীল" aria-label="চাঁদ দেখার ওপর নির্ভরশীল">🌙</span>@endif<span class="block text-xs text-muted-foreground" lang="en">{{ $holiday['en'] }}</span>@if (! empty($holiday['note']))<span class="block text-xs text-muted-foreground">{{ $holiday['note'] }}</span>@endif</td>
                        <td class="px-4 py-3"><span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap {{ $types[$holiday['type']][1] }}">{{ $types[$holiday['type']][0] }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-muted-foreground">🌙 চিহ্নিত ছুটির তারিখ চাঁদ দেখার ওপর নির্ভরশীল। গোলাপি সারির ছুটি শুক্র বা শনিবারে পড়েছে। ২০ মে বুদ্ধ পূর্ণিমা (সাধারণ ছুটি) ও ঈদুল আজহার শেষ দিনের ছুটি একই দিনে।</p>

    @include('seo.partials.signin', ['topic' => 'সরকারি চাকরির পরীক্ষা', 'class' => 'mt-8'])

    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">মাস অনুযায়ী ছুটি</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($byMonth as $month => $list)
            <div class="card p-5">
                <h3 class="flex items-center justify-between font-bold">{{ \App\Services\Calendars::MONTHS[$month - 1] }} <span class="rounded-full bg-primary/10 px-2 py-0.5 text-xs text-primary">{{ Bangla::digits($list->count()) }} দিন</span></h3>
                <ul class="mt-2 space-y-1.5 text-sm">
                    @foreach ($list as $holiday)
                        <li class="flex gap-2"><span class="w-12 shrink-0 font-semibold text-primary">{{ Bangla::digits($holiday['carbon']->day) }}</span><span>{{ $holiday['bn'] }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>

    <section class="card mt-12 p-6 md:p-8">
        <h2 class="text-xl font-extrabold">ঐচ্ছিক ছুটি</h2>
        <p class="mt-2 leading-relaxed text-muted-foreground">একজন কর্মচারী নিজ ধর্ম অনুযায়ী বছরে সর্বোচ্চ ৩ দিন ঐচ্ছিক ছুটি নিতে পারেন। ছুটি নেওয়ার আগে কর্তৃপক্ষকে জানাতে হয়।</p>
        <dl class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($config['optional'] as [$group, $list])
                <div class="rounded-xl bg-muted/50 p-4"><dt class="font-bold">{{ $group }}</dt><dd class="mt-1 text-sm text-muted-foreground">{{ $list }}</dd></div>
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
