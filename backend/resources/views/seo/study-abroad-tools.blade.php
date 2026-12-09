<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    @include('seo.partials.study-hero', ['kicker' => 'Study Abroad Tools · Free', 'heading' => 'বিদেশে পড়ার ক্যালকুলেটর ও টুলস', 'lead' => 'খরচ, ব্যাংক স্টেটমেন্ট, IELTS ব্যান্ড, CGPA ও আবেদনের টাইমলাইন — ফ্রি, সাইন-ইন ছাড়াই। সরকার নির্ধারিত অঙ্কগুলো অফিসিয়াল সূত্র থেকে নেওয়া।'])

    <div class="mt-10 grid gap-4 sm:grid-cols-2">
        @foreach ($tools as $slug => [$bn, $en, $about])
            <a href="/study-abroad/tools/{{ $slug }}" class="group rounded-2xl border border-slate-200 bg-white p-6 transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-[0_20px_40px_-24px_rgba(15,23,42,.35)]">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $en }}</p>
                <h2 class="mt-1 text-lg font-extrabold text-slate-900">{{ $bn }}</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $about }}</p>
                <p class="mt-4 text-sm font-bold text-slate-900">খুলুন <span class="inline-block transition group-hover:translate-x-1">→</span></p>
            </a>
        @endforeach
    </div>
</div>
