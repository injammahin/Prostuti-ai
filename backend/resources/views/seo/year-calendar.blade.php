@php
    use App\Services\Bangla;

    $yearBn = Bangla::digits($year);
    $weekdays = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি'];
@endphp
<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    <section class="hero rounded-3xl px-6 py-9 md:px-10 md:py-12">
        <p class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-bold">ইংরেজি · বাংলা তারিখ · সরকারি ছুটি</p>
        <h1 class="mt-4 text-[1.9rem] leading-tight font-extrabold md:text-[2.7rem]">{{ $yearBn }} সালের ক্যালেন্ডার</h1>
        <p class="mt-1 text-lg font-semibold text-white/85" lang="en">Bangladesh Calendar {{ $year }} with holidays</p>
        <p class="mt-4 max-w-2xl leading-relaxed text-white/90">১২ মাসের প্রতিটি দিনের সঙ্গে বাংলা তারিখ (বঙ্গাব্দ) এবং সব সরকারি ছুটি রঙ দিয়ে চিহ্নিত। ছুটির দিনে কার্সর রাখলে বা ট্যাপ করলে উপলক্ষ দেখবেন।</p>
        <div class="mt-6 flex flex-wrap gap-3 text-sm">
            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 font-semibold text-foreground"><span class="size-3 rounded-full bg-rose-500"></span> সরকারি ছুটি</span>
            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 font-semibold text-foreground"><span class="size-3 rounded-full bg-sky-200"></span> শুক্র ও শনিবার</span>
            <a href="/holidays-{{ $year }}" class="inline-flex items-center rounded-full bg-amber-400 px-3 py-1.5 font-bold text-[#0b1f3a]">ছুটির পূর্ণ তালিকা →</a>
        </div>
    </section>

    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($months as $month)
            <section class="card overflow-hidden p-0" aria-label="{{ $month['name'] }} {{ $yearBn }}">
                <header class="flex items-baseline justify-between gap-2 border-b bg-primary/5 px-4 py-3">
                    <h2 class="text-lg font-extrabold">{{ $month['name'] }} <span class="text-sm font-semibold text-muted-foreground" lang="en">{{ $month['english'] }}</span></h2>
                    <span class="text-xs font-semibold text-primary">{{ $month['bangla'] }}</span>
                </header>
                <div class="grid grid-cols-7 gap-1 p-3 text-center">
                    @foreach ($weekdays as $index => $weekday)
                        <span @class(['pb-1 text-[0.7rem] font-bold', 'text-rose-600' => $index >= 5, 'text-muted-foreground' => $index < 5])>{{ $weekday }}</span>
                    @endforeach
                    @for ($blank = 0; $blank < $month['offset']; $blank++)
                        <span></span>
                    @endfor
                    @foreach ($month['days'] as $day)
                        <span @if ($day['holiday']) title="{{ $day['holiday'] }}" @endif @class([
                            'relative flex aspect-square flex-col items-center justify-center rounded-lg leading-none',
                            'bg-rose-500 font-bold text-white' => $day['holiday'],
                            'bg-sky-100 text-sky-900' => ! $day['holiday'] && $day['weekday'] >= 5,
                        ])>
                            <span class="text-[0.95rem] font-semibold">{{ Bangla::digits($day['day']) }}</span>
                            <span @class(['mt-0.5 max-w-full truncate px-0.5 text-[0.6rem]', 'text-white/85' => $day['holiday'], 'font-bold text-primary' => ! $day['holiday'] && $day['banglaMonth'], 'text-muted-foreground' => ! $day['holiday'] && ! $day['banglaMonth']])>{{ $day['banglaMonth'] ?? Bangla::digits($day['bangla']) }}</span>
                        </span>
                    @endforeach
                </div>
                @if ($month['holidays']->isNotEmpty())
                    <ul class="space-y-1 border-t px-4 py-3 text-sm">
                        @foreach ($month['holidays'] as $holiday)
                            <li class="flex gap-2"><span class="w-8 shrink-0 font-bold text-rose-600">{{ Bangla::digits($holiday['carbon']->day) }}</span><span>{{ $holiday['bn'] }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>
    <p class="mt-3 text-xs text-muted-foreground">প্রতিটি ঘরের ছোট সংখ্যাটি বাংলা তারিখ; বাংলা মাসের প্রথম দিনে মাসের নাম দেখানো হয়েছে। বাংলা তারিখ বাংলা একাডেমির সংশোধিত বঙ্গাব্দ (২০১৯) অনুযায়ী। শুক্র ও শনিবার সাপ্তাহিক ছুটি।</p>

    @include('seo.partials.signin', ['topic' => 'সরকারি চাকরির পরীক্ষা', 'class' => 'mt-8'])
    @include('seo.partials.more-tools', ['current' => '/calendar-2027'])
</div>
