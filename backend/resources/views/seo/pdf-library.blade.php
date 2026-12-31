@php
    use App\Services\Bangla;

    $official = [
        ['বাংলাদেশ সরকারি কর্ম কমিশন (BPSC)', 'বিসিএস ও নন-ক্যাডার সিলেবাস, বিজ্ঞপ্তি', 'https://bpsc.gov.bd'],
        ['জাতীয় শিক্ষাক্রম ও পাঠ্যপুস্তক বোর্ড (NCTB)', 'প্রাথমিক থেকে উচ্চমাধ্যমিকের পাঠ্যবই PDF', 'https://nctb.gov.bd'],
        ['বেসরকারি শিক্ষক নিবন্ধন ও প্রত্যয়ন কর্তৃপক্ষ (NTRCA)', 'শিক্ষক নিবন্ধনের বিজ্ঞপ্তি ও সিলেবাস', 'https://www.ntrca.gov.bd'],
        ['প্রাথমিক শিক্ষা অধিদপ্তর (DPE)', 'প্রাথমিক সহকারী শিক্ষক নিয়োগ', 'https://dpe.gov.bd'],
        ['বাংলাদেশ ব্যাংক', 'ব্যাংক নিয়োগ বিজ্ঞপ্তি', 'https://www.bb.org.bd'],
    ];
@endphp
<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')

    <section class="hero rounded-3xl px-6 py-9 md:px-10 md:py-12">
        <p class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-bold">সিলেবাস ও বই ফ্রি · বিসিএস প্রশ্ন সমাধান PDF Pro-তে</p>
        <h1 class="mt-4 text-[1.9rem] leading-tight font-extrabold md:text-[2.7rem]">PDF লাইব্রেরি</h1>
        <p class="mt-1 text-lg font-semibold text-white/85" lang="en">PDF library: question solutions, syllabus &amp; books</p>
        <p class="mt-4 max-w-2xl leading-relaxed text-white/90">বিসিএসের বিগত প্রশ্ন সমাধান PDF, পরীক্ষার সিলেবাস, এনসিটিবির পাঠ্যবই ও সর্বশেষ নিয়োগ বিজ্ঞপ্তি এক জায়গায়। ডাউনলোড করুন বা অনলাইনে পড়ুন।</p>
        <div class="mt-6 flex flex-wrap gap-2 text-sm font-semibold">
            <a href="#bcs" class="rounded-full bg-white px-4 py-2 text-foreground">📄 বিসিএস প্রশ্ন PDF</a>
            <a href="#syllabus" class="rounded-full bg-white/15 px-4 py-2">📋 সিলেবাস</a>
            <a href="#books" class="rounded-full bg-white/15 px-4 py-2">📚 পাঠ্যবই</a>
            <a href="#circulars" class="rounded-full bg-white/15 px-4 py-2">📢 নিয়োগ বিজ্ঞপ্তি</a>
        </div>
    </section>

    <section id="bcs" class="mt-12 scroll-mt-24">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <h2 class="text-xl font-extrabold md:text-2xl">বিসিএস প্রশ্ন সমাধান PDF</h2>
            <span class="text-sm text-muted-foreground">{{ Bangla::digits($papers->count()) }}টি প্রশ্নপত্র</span>
        </div>
        <p class="mt-1 text-muted-foreground">প্রতিটি PDF-এ প্রশ্নের সঙ্গে সঠিক উত্তর আছে। PDF ডাউনলোড Pro সদস্যদের জন্য (নমুনা হিসেবে একটি PDF সবার জন্য খোলা)। অনলাইনে পড়া সবার জন্য, সঙ্গে ব্যাখ্যাও।</p>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($papers as $paper)
                <div class="card flex items-center gap-4 p-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-rose-50 text-xs font-extrabold text-rose-600">PDF</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold">{{ $paper['name_bn'] }} প্রশ্ন সমাধান</h3>
                        <p class="text-xs text-muted-foreground" lang="en">{{ $paper['name'] }}@if ($paper['year']) · {{ $paper['year'] }}@endif</p>
                        <p class="mt-1.5 flex flex-wrap gap-x-3 text-sm font-semibold">
                            <a href="{{ $paper['pdf'] }}" class="text-primary">⬇ ডাউনলোড @if ($paper['free'])<span class="rounded-full bg-emerald-600 px-1.5 py-px text-[10px] font-bold text-white">নমুনা · ফ্রি</span>@else<span class="rounded-full bg-indigo-600 px-1.5 py-px text-[10px] font-bold text-white">👑 Pro</span>@endif</a>
                            <a href="{{ $paper['path'] }}" class="text-muted-foreground hover:text-primary">অনলাইনে পড়ুন</a>
                        </p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @include('seo.partials.signin', ['topic' => 'বিসিএস পরীক্ষা', 'class' => 'mt-10'])

    <section id="syllabus" class="mt-12 scroll-mt-24">
        <h2 class="text-xl font-extrabold md:text-2xl">পরীক্ষার সিলেবাস ও নম্বর বণ্টন</h2>
        <p class="mt-1 text-muted-foreground">প্রতিটি পরীক্ষার বিষয়, নম্বর, সময় ও নেগেটিভ মার্কিং।</p>
        <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ($exams as $exam)
                <a href="{{ $exam['path'] }}" class="card group p-4 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md">
                    <span class="block font-bold group-hover:text-primary">{{ $exam['name'] }}</span>
                    <span class="mt-0.5 block text-xs text-muted-foreground">সিলেবাস দেখুন →</span>
                </a>
            @endforeach
        </div>
    </section>

    <section id="books" class="mt-12 scroll-mt-24">
        <h2 class="text-xl font-extrabold md:text-2xl">পাঠ্যবই ও অফিসিয়াল উৎস</h2>
        <p class="mt-1 text-muted-foreground">প্রাথমিক থেকে উচ্চমাধ্যমিকের পাঠ্যবই এনসিটিবি নিজেই বিনা মূল্যে PDF আকারে দেয়। বিসিএস ও ভর্তি প্রস্তুতির ভিত্তি এই বইগুলো। সিলেবাস ও বিজ্ঞপ্তির মূল কপি অফিসিয়াল ওয়েবসাইট থেকে নিন।</p>
        <div class="mt-5 grid gap-3 md:grid-cols-2">
            @foreach ($official as [$name, $text, $url])
                <a href="{{ $url }}" target="_blank" rel="noopener" class="card group flex items-center gap-4 p-4 transition hover:border-primary/40 hover:shadow-md">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-xl" aria-hidden="true">🏛️</span>
                    <span class="min-w-0 flex-1"><span class="block font-bold group-hover:text-primary">{{ $name }}</span><span class="block text-sm text-muted-foreground">{{ $text }}</span></span>
                    <span class="text-primary" aria-hidden="true">↗</span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($circulars->isNotEmpty())
        <section id="circulars" class="mt-12 scroll-mt-24">
            <h2 class="text-xl font-extrabold md:text-2xl">সর্বশেষ নিয়োগ বিজ্ঞপ্তি</h2>
            <p class="mt-1 text-muted-foreground">প্রতিটি বিজ্ঞপ্তির পাতায় অফিসিয়াল বিজ্ঞপ্তির লিংক আছে।</p>
            <ul class="mt-5 grid gap-3 md:grid-cols-2">
                @foreach ($circulars as $notice)
                    <li><a href="/notices/{{ $notice->slug }}" class="card flex items-center gap-3 p-4 transition hover:border-primary/40 hover:shadow-md"><span class="text-xl" aria-hidden="true">📢</span><span class="min-w-0 flex-1 font-semibold">{{ $notice->title_bn ?: $notice->title }}</span></a></li>
                @endforeach
            </ul>
            <p class="mt-4"><a href="/notices" class="font-semibold text-primary">সব নিয়োগ বিজ্ঞপ্তি →</a></p>
        </section>
    @endif

    @include('seo.partials.more-tools', ['current' => '/pdf-library'])
</div>
