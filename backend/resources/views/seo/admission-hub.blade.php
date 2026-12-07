<div class="bn mx-auto max-w-5xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.5rem] leading-snug font-extrabold md:text-[2rem]">বিশ্ববিদ্যালয় ভর্তি প্রশ্নব্যাংক ও সমাধান</h1>
    <p class="mt-3 leading-relaxed">ঢাকা বিশ্ববিদ্যালয়, রাজশাহী, জাহাঙ্গীরনগর, চট্টগ্রাম, জগন্নাথ ও খুলনা বিশ্ববিদ্যালয়, বুয়েট, কুয়েট, রুয়েট, MIST, গুচ্ছ, কৃষি গুচ্ছ এবং মেডিকেল ভর্তি পরীক্ষার ইউনিট ও সেশনভিত্তিক বিগত প্রশ্ন, সঠিক উত্তর ও ব্যাখ্যা। সম্পূর্ণ ফ্রি অনুশীলন।</p>

    <h2 class="mt-8 text-xl font-bold">বিশ্ববিদ্যালয় বেছে নিন</h2>
    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach ($institutions as $inst)
            <section class="card p-5">
                <h3 class="text-lg font-bold"><a href="/admission/{{ $inst['code'] }}" class="text-primary">{{ $inst['name_bn'] }}</a></h3>
                <p class="text-sm text-muted-foreground" lang="en">{{ $inst['name_en'] }}</p>
                @if (! empty($inst['units']))
                    <ul class="mt-3 flex flex-wrap gap-2 text-sm">
                        @foreach ($inst['units'] as $unit)
                            <li><a href="/admission/{{ $inst['code'] }}/{{ $unit['slug'] ?: $unit['code'] }}" class="rounded-full border px-3 py-1">{{ $unit['name_bn'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>

    @if (! empty($notices))
        <h2 class="mt-10 text-xl font-bold">সর্বশেষ ভর্তি বিজ্ঞপ্তি</h2>
        <ul class="mt-3 space-y-2">
            @foreach ($notices as $notice)
                <li><a href="/notices/{{ $notice['slug'] }}" class="text-primary">{{ $notice['title_bn'] ?: $notice['title'] }}</a></li>
            @endforeach
        </ul>
    @endif
</div>
