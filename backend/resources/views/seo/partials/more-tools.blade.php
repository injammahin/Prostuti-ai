{{-- Links between the reference pages. --}}
@php
    $tools = [
        '/ajker-tarikh' => ['📅', 'আজকের তারিখ', 'বাংলা, ইংরেজি ও আরবি'],
        '/holidays-2027' => ['🏖️', 'ছুটির তালিকা ২০২৭', 'সব সরকারি ছুটি'],
        '/calendar-2027' => ['🗓️', 'ক্যালেন্ডার ২০২৭', 'ছুটি ও বাংলা তারিখসহ'],
        '/districts' => ['🗺️', '৬৪ জেলার তথ্য', 'ইতিহাস ও উপজেলা'],
        '/pdf-library' => ['📚', 'ফ্রি PDF লাইব্রেরি', 'প্রশ্ন, সিলেবাস ও বই'],
        '/current-affairs' => ['📰', 'সাম্প্রতিক বিষয়াবলি', 'সাপ্তাহিক আপডেট'],
    ];
@endphp
<section class="no-print mt-12">
    <h2 class="text-xl font-extrabold md:text-2xl">আরও দরকারি পাতা</h2>
    <div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach ($tools as $href => [$icon, $name, $text])
            @continue($href === ($current ?? null))
            <a href="{{ $href }}" class="card group flex items-center gap-3 p-4 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-xl" aria-hidden="true">{{ $icon }}</span>
                <span class="min-w-0"><span class="block font-bold group-hover:text-primary">{{ $name }}</span><span class="block text-xs text-muted-foreground">{{ $text }}</span></span>
            </a>
        @endforeach
    </div>
</section>
