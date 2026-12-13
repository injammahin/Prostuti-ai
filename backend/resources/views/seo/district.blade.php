@php
    use App\Services\Bangla;
    $credit = fn (array $image): string => 'ছবি: '.e($image['author']).' · <a href="'.e($image['file_url']).'" target="_blank" rel="noopener nofollow" class="underline">'.e($image['license']).'</a>, উইকিমিডিয়া কমন্স';
    $withImages = $places->filter(fn ($place) => ! empty($place['image']));
    $credits = collect($hero ? [['name' => "{$district['name_bn']} জেলা", 'image' => $hero]] : [])
        ->merge($withImages->map(fn ($place) => ['name' => $place['name'], 'image' => $place['image']]))
        ->unique(fn ($item) => $item['image']['file_url']);
@endphp
<article class="bn pb-10" lang="bn">
    {{-- Hero: the district's photo, full width --}}
    <header class="relative isolate overflow-hidden bg-[#0b1f3a] text-white">
        @if ($hero)
            @php($small = str_replace('.webp', '-800.webp', $hero['src']))
            <img src="{{ $hero['src'] }}" @if ($hero['width'] >= 1200) srcset="{{ $small }} 800w, {{ $hero['src'] }} {{ $hero['width'] }}w" sizes="(min-width: 1024px) 1024px, 100vw" @endif alt="{{ $district['name_bn'] }} জেলা – {{ $district['name'] }} District, Bangladesh" width="{{ $hero['width'] }}" height="{{ $hero['height'] }}" fetchpriority="high" decoding="async" class="absolute inset-0 -z-10 size-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-t from-[#06142a] via-[#06142a]/60 to-[#06142a]/10" aria-hidden="true"></div>
        @else
            <div class="hero absolute inset-0 -z-10" aria-hidden="true"></div>
        @endif
        <div class="mx-auto flex min-h-[26rem] max-w-6xl flex-col justify-end px-4 pt-6 pb-10 md:min-h-[34rem] md:pb-14">
            <div class="mb-auto text-white/80 [&_a]:text-white/90">@include('seo.partials.crumbs')</div>
            <p class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <a href="/districts#{{ $division['slug'] }}" class="rounded-full bg-white/15 px-3 py-1 backdrop-blur">{{ $division['name_bn'] }} বিভাগ</a>
                @if ($district['known_as'])<span class="rounded-full bg-amber-400 px-3 py-1 text-[#0b1f3a]">{{ $district['known_as'] }}</span>@endif
            </p>
            <h1 class="mt-4 text-[2.4rem] leading-tight font-extrabold drop-shadow md:text-[3.6rem]">{{ $district['name_bn'] }} জেলা</h1>
            <p class="mt-1 text-lg font-semibold text-white/85" lang="en">{{ $district['name'] }} District, Bangladesh</p>
            <p class="mt-4 max-w-3xl text-[1.05rem] leading-relaxed text-white/90">{{ $district['about'] }}</p>
        </div>
        @if ($hero)
            <p class="absolute right-3 bottom-2 max-w-[90%] truncate text-[11px] text-white/70">{!! $credit($hero) !!}</p>
        @endif
    </header>

    <div class="mx-auto max-w-6xl px-4">
        {{-- Key numbers --}}
        <dl class="relative z-10 -mt-6 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
            <div class="card p-4"><dt class="text-xs text-muted-foreground">বিভাগ</dt><dd class="mt-1 text-lg font-extrabold">{{ $division['name_bn'] }}</dd></div>
            <div class="card p-4"><dt class="text-xs text-muted-foreground">উপজেলা</dt><dd class="mt-1 text-lg font-extrabold">{{ $count }}টি</dd></div>
            @if ($area)<div class="card p-4"><dt class="text-xs text-muted-foreground">আয়তন</dt><dd class="mt-1 text-lg font-extrabold">{{ $area }} <span class="text-sm font-semibold">বর্গকিমি</span></dd></div>@endif
            @if ($population)<div class="card p-4"><dt class="text-xs text-muted-foreground">জনসংখ্যা{{ $populationYear ? " ({$populationYear})" : '' }}</dt><dd class="mt-1 text-lg font-extrabold">{{ $population }}</dd></div>@endif
            <div class="card p-4"><dt class="text-xs text-muted-foreground">দর্শনীয় স্থান</dt><dd class="mt-1 text-lg font-extrabold">{{ Bangla::digits(count($district['places'])) }}টি</dd></div>
            <div class="card p-4"><dt class="text-xs text-muted-foreground">অফিসিয়াল ওয়েবসাইট</dt><dd class="mt-1 truncate"><a href="{{ $district['website'] }}" target="_blank" rel="noopener" class="font-bold text-primary">জেলা তথ্য বাতায়ন ↗</a></dd></div>
        </dl>

        {{-- On this page --}}
        <nav class="mt-6 flex gap-2 overflow-x-auto pb-1 text-sm font-semibold" aria-label="এই পাতায়">
            @foreach (['about' => 'পরিচিতি', 'places' => 'দর্শনীয় স্থান', 'facts' => 'পরীক্ষার তথ্য', 'upazilas' => 'উপজেলা', 'map' => 'মানচিত্র', 'faq' => 'প্রশ্নোত্তর'] as $id => $label)
                <a href="#{{ $id }}" class="shrink-0 rounded-full border bg-card px-4 py-1.5 transition hover:border-primary/40 hover:text-primary">{{ $label }}</a>
            @endforeach
        </nav>

        {{-- About --}}
        <section id="about" class="mt-10 grid gap-8 lg:grid-cols-[1.6fr_1fr]">
            <div>
                <h2 class="text-2xl font-extrabold md:text-3xl">{{ $district['name_bn'] }} জেলার পরিচিতি</h2>
                @if (empty($media['intro']))
                    <p class="mt-4 text-[1.05rem] leading-[1.9]">{{ $district['about'] }}</p>
                @endif
                @if (! empty($media['intro']))
                    <p class="mt-4 text-[1.05rem] leading-[1.9]">{{ $media['intro'] }}</p>
                    <p class="mt-2 text-xs text-muted-foreground">সূত্র: <a href="{{ $media['intro_url'] }}" target="_blank" rel="noopener" class="underline">বাংলা উইকিপিডিয়া</a> (CC BY-SA 4.0)</p>
                @endif
            </div>
            <aside class="card h-fit p-5">
                <h3 class="font-extrabold">এক নজরে {{ $district['name_bn'] }}</h3>
                <dl class="mt-3 divide-y text-sm">
                    <div class="flex justify-between gap-4 py-2"><dt class="text-muted-foreground">ইংরেজি নাম</dt><dd class="font-semibold" lang="en">{{ $district['name'] }}</dd></div>
                    <div class="flex justify-between gap-4 py-2"><dt class="text-muted-foreground">বিভাগ</dt><dd class="font-semibold">{{ $division['name_bn'] }}</dd></div>
                    <div class="flex justify-between gap-4 py-2"><dt class="text-muted-foreground">উপজেলা</dt><dd class="font-semibold">{{ $count }}টি</dd></div>
                    @if ($area)<div class="flex justify-between gap-4 py-2"><dt class="text-muted-foreground">আয়তন</dt><dd class="font-semibold">{{ $area }} বর্গকিমি</dd></div>@endif
                    @if ($population)<div class="flex justify-between gap-4 py-2"><dt class="text-muted-foreground">জনসংখ্যা</dt><dd class="font-semibold">{{ $population }}{{ $populationYear ? " ({$populationYear})" : '' }}</dd></div>@endif
                    <div class="flex justify-between gap-4 py-2"><dt class="text-muted-foreground">অবস্থান</dt><dd class="font-semibold" lang="en">{{ number_format($district['lat'], 2) }}°N, {{ number_format($district['lon'], 2) }}°E</dd></div>
                </dl>
                @if ($area || $population)<p class="mt-3 text-[11px] text-muted-foreground">আয়তন ও জনসংখ্যা: <a href="https://www.wikidata.org/wiki/{{ $media['wikidata'] }}" target="_blank" rel="noopener" class="underline">উইকিডেটা</a></p>@endif
            </aside>
        </section>

        {{-- Places --}}
        <section id="places" class="mt-14">
            <h2 class="text-2xl font-extrabold md:text-3xl">{{ $district['name_bn'] }} জেলার দর্শনীয় স্থান</h2>
            <p class="mt-1 text-muted-foreground">{{ $district['name_bn'] }} ভ্রমণে যা দেখবেন: {{ Bangla::digits(count($district['places'])) }}টি উল্লেখযোগ্য স্থান।</p>
            <ol class="mt-6 grid gap-5 md:grid-cols-2">
                @foreach ($places as $place)
                    <li @class(['card group overflow-hidden', 'md:col-span-2' => $loop->first && ! empty($place['image']) && count($places) % 2 === 1])>
                        <figure>
                            @if (! empty($place['image']))
                                <div @class(['relative overflow-hidden bg-muted', 'aspect-[16/10]', 'md:aspect-[21/9]' => $loop->first && count($places) % 2 === 1])>
                                    <img src="{{ $place['image']['src'] }}" alt="{{ $place['name'] }}, {{ $district['name_bn'] }}" width="{{ $place['image']['width'] }}" height="{{ $place['image']['height'] }}" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                    <span class="absolute top-3 left-3 grid size-9 place-items-center rounded-full bg-white/90 text-sm font-extrabold text-primary shadow">{{ Bangla::digits($loop->iteration) }}</span>
                                </div>
                            @endif
                            <figcaption class="p-5">
                                <h3 class="flex items-start gap-3 text-lg font-extrabold">
                                    @if (empty($place['image']))<span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary/10 text-sm text-primary">{{ Bangla::digits($loop->iteration) }}</span>@endif
                                    <span>{{ $place['name'] }}</span>
                                </h3>
                                @if (! empty($place['summary']))
                                    <p class="mt-2 leading-relaxed text-muted-foreground">{{ $place['summary'] }}</p>
                                @endif
                                <p class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-muted-foreground">
                                    @if (! empty($place['image']))<span>{!! $credit($place['image']) !!}</span>@endif
                                    @if (! empty($place['url']))<a href="{{ $place['url'] }}" target="_blank" rel="noopener" class="underline">{{ str_contains($place['url'], 'wikipedia.org') ? 'উইকিপিডিয়ায় আরও পড়ুন' : 'সূত্র দেখুন' }}</a>@endif
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($place['name'].', '.$district['name'].', Bangladesh') }}" target="_blank" rel="noopener nofollow" class="underline">ম্যাপে দেখুন</a>
                                </p>
                            </figcaption>
                        </figure>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Exam facts --}}
        <section id="facts" class="mt-14 rounded-3xl border border-primary/20 bg-primary/5 p-6 md:p-8">
            <h2 class="text-2xl font-extrabold">পরীক্ষার জন্য গুরুত্বপূর্ণ তথ্য</h2>
            <p class="mt-1 text-sm text-muted-foreground">বিসিএস, ব্যাংক ও অন্যান্য চাকরি পরীক্ষার সাধারণ জ্ঞান অংশে এমন তথ্য প্রায়ই আসে।</p>
            <ul class="mt-4 space-y-2.5">
                @foreach ($district['facts'] as $fact)
                    <li class="flex gap-3 leading-relaxed"><span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-success text-[0.7rem] text-white" aria-hidden="true">✓</span><span>{{ $fact }}</span></li>
                @endforeach
            </ul>
        </section>

        @include('seo.partials.signin', ['topic' => 'বিসিএস সাধারণ জ্ঞান', 'class' => 'mt-8'])

        {{-- Upazilas --}}
        <section id="upazilas" class="mt-14">
            <h2 class="text-2xl font-extrabold">{{ $district['name_bn'] }} জেলার {{ $count }}টি উপজেলা</h2>
            <ul class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-4">
                @foreach ($district['upazilas'] as $upazila)
                    <li class="rounded-xl border bg-card px-3.5 py-2.5"><span class="block font-semibold">{{ $upazila['name_bn'] }}</span><span class="block text-xs text-muted-foreground" lang="en">{{ $upazila['name'] }}</span></li>
                @endforeach
            </ul>
        </section>

        {{-- Map --}}
        <section id="map" class="mt-14">
            <h2 class="text-2xl font-extrabold">মানচিত্রে {{ $district['name_bn'] }}</h2>
            <div class="card mt-4 overflow-hidden">
                <iframe title="{{ $district['name_bn'] }} জেলার মানচিত্র" src="https://www.openstreetmap.org/export/embed.html?bbox={{ $district['lon'] - 0.35 }}%2C{{ $district['lat'] - 0.25 }}%2C{{ $district['lon'] + 0.35 }}%2C{{ $district['lat'] + 0.25 }}&amp;layer=mapnik&amp;marker={{ $district['lat'] }}%2C{{ $district['lon'] }}" loading="lazy" class="aspect-[16/9] w-full border-0 md:aspect-[21/9]"></iframe>
                <p class="flex justify-between gap-3 px-4 py-2 text-xs text-muted-foreground"><span>© OpenStreetMap contributors</span><a href="https://www.openstreetmap.org/?mlat={{ $district['lat'] }}&amp;mlon={{ $district['lon'] }}#map=10/{{ $district['lat'] }}/{{ $district['lon'] }}" target="_blank" rel="noopener" class="font-semibold text-primary">বড় মানচিত্র ↗</a></p>
            </div>
        </section>

        <div id="faq">@include('seo.partials.faq')</div>

        {{-- Other districts --}}
        <section class="mt-14">
            <h2 class="text-2xl font-extrabold">{{ $division['name_bn'] }} বিভাগের অন্য জেলা</h2>
            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($neighbours as $other)
                    <li>
                        <a href="/districts/{{ $other['slug'] }}" class="group relative block aspect-[4/3] overflow-hidden rounded-2xl bg-[#0b1f3a] text-white">
                            @if ($other['thumb'])<img src="{{ $other['thumb'] }}" alt="{{ $other['name_bn'] }} জেলা" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover opacity-80 transition duration-500 group-hover:scale-105">@endif
                            <span class="absolute inset-0 bg-gradient-to-t from-black/75 to-transparent" aria-hidden="true"></span>
                            <span class="absolute bottom-3 left-3 text-lg font-extrabold">{{ $other['name_bn'] }}<span class="block text-xs font-semibold text-white/75" lang="en">{{ $other['name'] }}</span></span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="/districts" class="mt-4 inline-block rounded-full bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground">সব ৬৪ জেলা →</a>
        </section>

        {{-- Photo credits --}}
        @if ($credits->isNotEmpty())
            <section class="mt-14 rounded-2xl border bg-card p-5">
                <h2 class="font-extrabold">ছবির কৃতজ্ঞতা</h2>
                <p class="mt-1 text-xs text-muted-foreground">এই পাতার সব ছবি উইকিমিডিয়া কমন্স থেকে, আলোকচিত্রীদের মুক্ত লাইসেন্সে। ছবির মালিকদের প্রতি কৃতজ্ঞতা।</p>
                <ul class="mt-3 space-y-1.5 text-xs leading-relaxed">
                    @foreach ($credits as $item)
                        <li><span class="font-semibold">{{ $item['name'] }}:</span> {!! $credit($item['image']) !!}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <p class="mt-10 text-xs leading-relaxed text-muted-foreground">উপজেলার নাম বাংলাদেশ পরিসংখ্যান ব্যুরোর প্রশাসনিক কোড ও জেলা তথ্য বাতায়ন অনুযায়ী। বিস্তারিত ও হালনাগাদ তথ্যের জন্য <a href="{{ $district['website'] }}" target="_blank" rel="noopener" class="underline">{{ $district['name_bn'] }} জেলার অফিসিয়াল ওয়েবসাইট</a> দেখুন। কোনো ভুল পেলে <a href="/contact" class="underline">আমাদের জানান</a>।</p>
        @include('seo.partials.more-tools', ['current' => '/districts'])
    </div>
</article>
