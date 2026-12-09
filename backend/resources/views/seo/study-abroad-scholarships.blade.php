<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    @include('seo.partials.study-hero', [
        'kicker' => $year ? "Scholarships {$year} · Bangladesh" : 'Scholarships for Bangladeshi students',
        'heading' => $year ? "স্কলারশিপ {$yearBn}: বিদেশে পড়ার সরকারি বৃত্তি" : 'বিদেশে পড়ার স্কলারশিপ',
        'lead' => $year ? "{$yearBn} সালে ভর্তির জন্য কোন স্কলারশিপের আবেদন বন্ধ হয়ে গেছে আর কোনটির জন্য এখনই প্রস্তুতি নেবেন — অফিসিয়াল লিংকসহ।" : 'বাংলাদেশিরা আবেদন করতে পারেন এমন সরকারি স্কলারশিপ: যোগ্যতা, সুবিধা ও আবেদনের সময়।',
    ])

    @if ($year)
        <p class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 text-sm leading-relaxed text-slate-700">বড় সরকারি স্কলারশিপের আবেদন সাধারণত ভর্তির ৯–১২ মাস আগে বন্ধ হয়। তাই {{ $yearBn }} সালে ভর্তির অনেক আবেদন ইতিমধ্যে বন্ধ — এগুলোর পরের চক্রের জন্য এখনই IELTS, রেফারেন্স ও স্টেটমেন্ট প্রস্তুত করুন।</p>
    @endif

    <div class="mt-6">
        @foreach ($scholarships as $s)
            @include('seo.partials.study-scholarship', ['s' => $s])
        @endforeach
    </div>

    <div class="mt-8 flex flex-wrap gap-3 text-sm font-bold">
        <a href="/study-abroad/tools/scholarship-finder" class="rounded-full bg-slate-900 px-5 py-2.5 text-white hover:bg-slate-700">স্কলারশিপ ফাইন্ডার →</a>
        <a href="{{ $year ? '/study-abroad/scholarships' : '/study-abroad/scholarships/2027' }}" class="rounded-full border border-slate-300 px-5 py-2.5 text-slate-800 hover:border-slate-500">{{ $year ? 'সব স্কলারশিপ' : 'স্কলারশিপ ২০২৭' }}</a>
    </div>

    @include('seo.partials.study-disclaimer')
    @include('seo.partials.study-faq')
</div>
