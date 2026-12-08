@php use App\Services\Bangla; @endphp
<article class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    <section class="hero rounded-3xl px-6 py-9 md:px-10 md:py-12">
        <p class="inline-flex flex-wrap items-center gap-2 text-xs font-bold">
            <a href="/districts#{{ $division['slug'] }}" class="rounded-full bg-white/15 px-3 py-1">{{ $division['name_bn'] }} বিভাগ</a>
            @if ($district['known_as'])<span class="rounded-full bg-amber-400 px-3 py-1 text-[#0b1f3a]">{{ $district['known_as'] }}</span>@endif
        </p>
        <h1 class="mt-4 text-[2rem] leading-tight font-extrabold md:text-[2.8rem]">{{ $district['name_bn'] }} জেলা</h1>
        <p class="mt-1 text-lg font-semibold text-white/85" lang="en">{{ $district['name'] }} District, Bangladesh</p>
        <p class="mt-4 max-w-3xl leading-relaxed text-white/90">{{ $district['about'] }}</p>
    </section>

    <dl class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div class="card p-4"><dt class="text-xs text-muted-foreground">বিভাগ</dt><dd class="mt-1 text-lg font-extrabold">{{ $division['name_bn'] }}</dd></div>
        <div class="card p-4"><dt class="text-xs text-muted-foreground">উপজেলা</dt><dd class="mt-1 text-lg font-extrabold">{{ $count }}টি</dd></div>
        <div class="card p-4"><dt class="text-xs text-muted-foreground">মানচিত্র</dt><dd class="mt-1"><a href="https://www.openstreetmap.org/?mlat={{ $district['lat'] }}&amp;mlon={{ $district['lon'] }}#map=10/{{ $district['lat'] }}/{{ $district['lon'] }}" target="_blank" rel="noopener" class="font-bold text-primary">মানচিত্রে দেখুন ↗</a></dd></div>
        <div class="card p-4"><dt class="text-xs text-muted-foreground">অফিসিয়াল ওয়েবসাইট</dt><dd class="mt-1 truncate"><a href="{{ $district['website'] }}" target="_blank" rel="noopener" class="font-bold text-primary">জেলা তথ্য বাতায়ন ↗</a></dd></div>
    </dl>

    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">{{ $district['name_bn'] }} জেলার দর্শনীয় স্থান</h2>
    <ol class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach ($district['places'] as $place)
            <li class="card flex items-center gap-3 p-4">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground">{{ Bangla::digits($loop->iteration) }}</span>
                <span class="font-semibold">{{ $place }}</span>
            </li>
        @endforeach
    </ol>

    <section class="mt-12 rounded-3xl border border-primary/20 bg-primary/5 p-6 md:p-8">
        <h2 class="text-xl font-extrabold md:text-2xl">পরীক্ষার জন্য গুরুত্বপূর্ণ তথ্য</h2>
        <p class="mt-1 text-sm text-muted-foreground">বিসিএস, ব্যাংক ও অন্যান্য চাকরি পরীক্ষার সাধারণ জ্ঞান অংশে এমন তথ্য প্রায়ই আসে।</p>
        <ul class="mt-4 space-y-2.5">
            @foreach ($district['facts'] as $fact)
                <li class="flex gap-3 leading-relaxed"><span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-success text-[0.7rem] text-white" aria-hidden="true">✓</span><span>{{ $fact }}</span></li>
            @endforeach
        </ul>
    </section>

    @include('seo.partials.signin', ['topic' => 'বিসিএস সাধারণ জ্ঞান', 'class' => 'mt-8'])

    <h2 class="mt-12 text-xl font-extrabold md:text-2xl">{{ $district['name_bn'] }} জেলার {{ $count }}টি উপজেলা</h2>
    <ul class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-4">
        @foreach ($district['upazilas'] as $upazila)
            <li class="rounded-xl border bg-card px-3.5 py-2.5"><span class="block font-semibold">{{ $upazila['name_bn'] }}</span><span class="block text-xs text-muted-foreground" lang="en">{{ $upazila['name'] }}</span></li>
        @endforeach
    </ul>

    @include('seo.partials.faq')

    <section class="mt-12">
        <h2 class="text-xl font-extrabold md:text-2xl">{{ $division['name_bn'] }} বিভাগের অন্য জেলা</h2>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($neighbours as $other)
                <a href="/districts/{{ $other['slug'] }}" class="rounded-full border bg-card px-3.5 py-1.5 text-sm font-semibold transition hover:border-primary/40 hover:text-primary">{{ $other['name_bn'] }}</a>
            @endforeach
            <a href="/districts" class="rounded-full bg-primary px-3.5 py-1.5 text-sm font-semibold text-primary-foreground">সব ৬৪ জেলা →</a>
        </div>
    </section>

    <p class="mt-10 text-xs leading-relaxed text-muted-foreground">উপজেলার নাম বাংলাদেশ পরিসংখ্যান ব্যুরোর প্রশাসনিক কোড ও জেলা তথ্য বাতায়ন অনুযায়ী। বিস্তারিত ও হালনাগাদ তথ্যের জন্য <a href="{{ $district['website'] }}" target="_blank" rel="noopener" class="underline">{{ $district['name_bn'] }} জেলার অফিসিয়াল ওয়েবসাইট</a> দেখুন। কোনো ভুল পেলে <a href="/contact" class="underline">আমাদের জানান</a>।</p>
    @include('seo.partials.more-tools', ['current' => '/districts'])
</article>
