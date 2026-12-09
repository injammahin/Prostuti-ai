@php
    // Same list as the React NotFound page.
    $popular = [
        ['/notices', '📢', 'চাকরির বিজ্ঞপ্তি'],
        ['/bcs', '📘', 'বিসিএস প্রশ্ন ব্যাংক'],
        ['/admission', '🎓', 'বিশ্ববিদ্যালয় ভর্তি'],
        ['/current-affairs', '📰', 'সাম্প্রতিক সাধারণ জ্ঞান'],
        ['/model-tests', '📝', 'মডেল টেস্ট'],
        ['/holidays-2027', '🏖️', 'সরকারি ছুটি ২০২৭'],
        ['/ajker-tarikh', '📅', 'আজকের তারিখ'],
        ['/districts', '🗺️', '৬৪ জেলার তথ্য'],
    ];
@endphp
<div class="bn mx-auto max-w-5xl px-4 py-8 md:py-12" lang="bn">
    <section class="hero relative overflow-hidden rounded-3xl px-6 py-12 text-center md:py-16">
        <p class="text-[5.5rem] leading-none font-extrabold tracking-tight opacity-90 md:text-[8rem]" aria-hidden="true">404</p>
        <h1 class="mt-3 text-2xl font-extrabold md:text-3xl">পাতাটি খুঁজে পাওয়া যায়নি</h1>
        <p class="mx-auto mt-2 max-w-md text-white/85">লিংকটি ভুল হতে পারে, অথবা পাতাটি সরানো হয়েছে। নিচের কোনো একটি দেখুন।</p>
        <p class="mt-1 text-sm text-white/70" lang="en">This page doesn't exist.</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="/" class="rounded-full bg-white px-5 py-2.5 font-bold text-foreground shadow-sm transition hover:shadow-md">হোমে যান</a>
            <a href="/notices" class="rounded-full bg-white/15 px-5 py-2.5 font-semibold transition hover:bg-white/25">সর্বশেষ বিজ্ঞপ্তি →</a>
        </div>
    </section>

    <h2 class="mt-10 text-lg font-extrabold md:text-xl">জনপ্রিয় পাতা</h2>
    <ul class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($popular as [$path, $icon, $name])
            <li>
                <a href="{{ $path }}" class="card group flex h-full items-center gap-3 p-4 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-xl" aria-hidden="true">{{ $icon }}</span>
                    <span class="min-w-0 font-semibold group-hover:text-primary">{{ $name }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    <p class="mt-8 text-center text-sm text-muted-foreground">আমাদের সাইটের কোনো লিংক ভাঙা মনে হলে <a href="/contact" class="font-semibold text-primary">আমাদের জানান</a></p>
</div>
