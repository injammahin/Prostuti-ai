@php use App\Services\Bangla; @endphp
<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    <section class="hero rounded-3xl px-6 py-9 md:px-10 md:py-12">
        <p class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-bold">সাধারণ জ্ঞান · বাংলাদেশ বিষয়াবলি</p>
        <h1 class="mt-4 text-[1.9rem] leading-tight font-extrabold md:text-[2.7rem]">বাংলাদেশের ৬৪ জেলার তথ্য</h1>
        <p class="mt-1 text-lg font-semibold text-white/85" lang="en">64 districts of Bangladesh: history, places &amp; upazilas</p>
        <p class="mt-4 max-w-2xl leading-relaxed text-white/90">প্রতিটি জেলার সংক্ষিপ্ত ইতিহাস, দর্শনীয় স্থান, উপজেলার তালিকা ও চাকরি পরীক্ষায় আসা গুরুত্বপূর্ণ তথ্য। বিসিএস, ব্যাংক ও প্রাথমিকের সাধারণ জ্ঞান প্রস্তুতির জন্য।</p>
        <ul class="mt-6 grid max-w-lg grid-cols-3 gap-3 text-center">
            @foreach ([['৮', 'বিভাগ'], ['৬৪', 'জেলা'], [Bangla::digits($upazilas), 'উপজেলা']] as [$value, $label])
                <li class="rounded-2xl bg-white/15 px-3 py-3"><strong class="block text-2xl font-extrabold">{{ $value }}</strong><span class="text-sm text-white/85">{{ $label }}</span></li>
            @endforeach
        </ul>
    </section>

    <nav class="no-print mt-6 flex flex-wrap gap-2" aria-label="বিভাগ">
        @foreach ($divisions as $division)
            <a href="#{{ $division['slug'] }}" class="rounded-full border bg-card px-3.5 py-1.5 text-sm font-semibold transition hover:border-primary/40 hover:text-primary">{{ $division['name_bn'] }} ({{ Bangla::digits($division['districts']->count()) }})</a>
        @endforeach
    </nav>

    @foreach ($divisions as $division)
        <section id="{{ $division['slug'] }}" class="mt-10 scroll-mt-24">
            <div class="flex items-baseline justify-between gap-2 border-b pb-2">
                <h2 class="text-xl font-extrabold md:text-2xl">{{ $division['name_bn'] }} বিভাগ <span class="text-base font-semibold text-muted-foreground" lang="en">{{ $division['name'] }}</span></h2>
                <span class="text-sm text-muted-foreground">{{ Bangla::digits($division['districts']->count()) }}টি জেলা</span>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($division['districts'] as $district)
                    <a href="/districts/{{ $district['slug'] }}" class="card group relative overflow-hidden p-4 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md">
                        <span class="block text-lg font-extrabold group-hover:text-primary">{{ $district['name_bn'] }}</span>
                        <span class="block text-xs text-muted-foreground" lang="en">{{ $district['name'] }}</span>
                        <span class="mt-2 inline-block rounded-full bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">{{ Bangla::digits(count($district['upazilas'])) }}টি উপজেলা</span>
                        @if ($district['known_as'])<span class="mt-1 block truncate text-xs text-muted-foreground">{{ $district['known_as'] }}</span>@endif
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    @include('seo.partials.signin', ['topic' => 'বিসিএস সাধারণ জ্ঞান', 'class' => 'mt-10'])
    @include('seo.partials.faq')
    @include('seo.partials.more-tools', ['current' => '/districts'])
</div>
