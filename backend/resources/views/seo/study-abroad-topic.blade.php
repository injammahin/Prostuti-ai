@php
    use App\Services\Bangla;
    $source = fn (string $url): string => parse_url($url, PHP_URL_HOST);
    $name = $country['name_bn'];
    [$heading, $lead] = match ($topic) {
        'cost' => ["{$country['in_bn']} পড়ার খরচ", "বাংলাদেশ থেকে {$country['in_bn']} পড়তে সরকার নির্ধারিত ফি ও আর্থিক প্রমাণের অঙ্ক, আর বাকি খরচের হিসাব কীভাবে করবেন।"],
        'visa-checklist' => ["{$country['of_bn']} স্টুডেন্ট ভিসা চেকলিস্ট", 'আবেদনের আগে প্রতিটি কাগজ টিক দিয়ে মিলিয়ে নিন। এই পাতা প্রিন্ট করেও রাখতে পারেন।'],
        'universities' => ["{$country['of_bn']} বিশ্ববিদ্যালয়", 'বাংলাদেশি শিক্ষার্থীদের মধ্যে পরিচিত বিশ্ববিদ্যালয় ও স্বীকৃত প্রতিষ্ঠান যাচাইয়ের অফিসিয়াল ডেটাবেস।'],
        'scholarships' => ["{$country['in_bn']} পড়ার স্কলারশিপ", 'বাংলাদেশিদের আবেদনযোগ্য সরকারি স্কলারশিপ ও বিশ্ববিদ্যালয়ের ফান্ডিং খোঁজার উপায়।'],
        'part-time-jobs' => ["{$country['in_bn']} পার্ট-টাইম কাজ", 'পড়ার সময় কাজের আইনি সীমা — সীমা ভাঙলে ভিসা বাতিল হতে পারে।'],
        'pr-pathway' => ["{$country['in_bn']} পড়া শেষে কাজ ও PR", 'পড়া শেষে কাজের ভিসা ও দীর্ঘমেয়াদে থাকার অফিসিয়াল পথ।'],
    };
    $costFacts = collect($country['cost_facts'])->map(fn (int $index): array => $country['facts'][$index]);
@endphp
<div class="bn mx-auto max-w-6xl px-4 py-6 md:py-10" lang="bn">
    @include('seo.partials.study-hero', ['kicker' => '<img src="/images/abroad/flags/'.e($country['slug']).'.svg" alt="" width="27" height="18" class="mr-1 inline h-[18px] w-[27px] rounded-[2px] object-cover"> '.e($country['name_en']).' · '.e($topics[$topic][1]), 'heading' => $heading, 'lead' => $lead])

    <nav class="mt-6" aria-label="{{ $name }} গাইডের অন্য অংশ">@include('seo.partials.study-topics')</nav>

    <div class="mt-10">
        @switch($topic)
            @case('cost')
                <h2 class="text-xl font-extrabold text-slate-900 md:text-2xl">সরকার নির্ধারিত খরচ</h2>
                @if ($costFacts->isEmpty())
                    <p class="mt-3 text-sm text-slate-600">{{ $country['of_bn'] }} জন্য নির্দিষ্ট সরকারি অঙ্ক আমরা এখনো যাচাই করতে পারিনি। নিচের অফিসিয়াল লিংক দেখুন।</p>
                @endif
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($costFacts as $fact)
                        <div class="rounded-2xl border border-slate-200 bg-white p-5">
                            <h3 class="text-sm font-semibold text-slate-500">{{ $fact['label'] }}</h3>
                            <p class="mt-2 font-bold text-slate-900">{{ $fact['value'] }}</p>
                            <a href="{{ $fact['source'] }}" target="_blank" rel="noopener nofollow" class="mt-3 inline-block text-xs font-semibold text-slate-500 underline underline-offset-4">সূত্র: {{ $source($fact['source']) }} ↗</a>
                        </div>
                    @endforeach
                </div>
                <h2 class="mt-10 text-xl font-extrabold text-slate-900">মোট খরচে যা যা ধরবেন</h2>
                <ul class="mt-4 grid gap-2 text-sm text-slate-700 sm:grid-cols-2">
                    @foreach (['টিউশন ফি (বিশ্ববিদ্যালয়ের ওয়েবসাইট/অফার লেটার অনুযায়ী)', 'থাকা-খাওয়া ও যাতায়াত', 'ভিসা ও সংশ্লিষ্ট সরকারি ফি', 'স্বাস্থ্যবিমা বা হেলথ সারচার্জ', 'ইংরেজি পরীক্ষার ফি', 'বিমানভাড়া ও প্রথম মাসের প্রস্তুতি'] as $item)
                        <li class="flex gap-2 rounded-lg bg-white p-3 ring-1 ring-slate-200"><span class="text-slate-400">—</span>{{ $item }}</li>
                    @endforeach
                </ul>
                <a href="/study-abroad/tools/cost-calculator" class="mt-6 inline-flex rounded-full bg-abroad-ink px-5 py-2.5 text-sm font-bold text-white hover:bg-abroad-blue">খরচ ক্যালকুলেটরে টাকায় হিসাব করুন →</a>
                @break

            @case('visa-checklist')
                <div class="grid gap-8 md:grid-cols-2">
                    <section>
                        <h2 class="text-xl font-extrabold text-slate-900">কাগজের চেকলিস্ট</h2>
                        <ul class="mt-4 space-y-2">
                            @foreach ($country['requirements'] as $item)
                                <li><label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 bg-white p-3 text-sm leading-relaxed text-slate-700 has-[:checked]:border-emerald-300 has-[:checked]:bg-emerald-50"><input type="checkbox" class="mt-1 size-4 shrink-0 accent-slate-900">{{ $item }}</label></li>
                            @endforeach
                        </ul>
                    </section>
                    <section>
                        <h2 class="text-xl font-extrabold text-slate-900">আবেদনের ধাপ</h2>
                        <ol class="mt-4 space-y-3">
                            @foreach ($country['steps'] as $step)
                                <li class="flex gap-3 text-sm leading-relaxed text-slate-700"><span class="grid size-6 shrink-0 place-items-center rounded-full border border-slate-300 text-xs font-bold text-slate-900">{{ Bangla::digits((string) $loop->iteration) }}</span>{{ $step }}</li>
                            @endforeach
                        </ol>
                    </section>
                </div>
                <h2 class="mt-10 text-xl font-extrabold text-slate-900">যে ভুলে ভিসা প্রত্যাখ্যান হয়</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($country['mistakes'] as $mistake)
                        <li class="flex gap-3 rounded-xl border border-rose-100 bg-rose-50/50 p-4 text-sm text-slate-800"><span class="text-rose-500" aria-hidden="true">✕</span>{{ $mistake }}</li>
                    @endforeach
                </ul>
                <a href="/study-abroad/tools/eligibility-checker" class="mt-6 inline-flex rounded-full bg-abroad-ink px-5 py-2.5 text-sm font-bold text-white hover:bg-abroad-blue">প্রস্তুতি যাচাই টুল →</a>
                @break

            @case('universities')
                <h2 class="text-xl font-extrabold text-slate-900">পরিচিত কয়েকটি বিশ্ববিদ্যালয়</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($country['universities'] as $university)
                        <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-800">{{ $university }}</li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-slate-500">তালিকাটি র‍্যাংকিং নয়; ভর্তির শর্ত ও ফি প্রতিটি বিশ্ববিদ্যালয়ের ওয়েবসাইটে দেখুন।</p>
                <a href="{{ $country['uni_search'][1] }}" target="_blank" rel="noopener" class="mt-6 flex items-center justify-between rounded-2xl bg-abroad-ink p-5 text-white hover:bg-slate-800"><span><span class="block text-xs text-slate-300">স্বীকৃত প্রতিষ্ঠান যাচাই করুন</span><span class="font-bold">{{ $country['uni_search'][0] }}</span></span><span>↗</span></a>
                <h2 class="mt-10 text-xl font-extrabold text-slate-900">ইনটেক</h2>
                <ul class="mt-3 space-y-1 text-sm text-slate-700">
                    @foreach ($country['intakes'] as $intake)<li>— {{ $intake }}</li>@endforeach
                </ul>
                @if ($country['slug'] === 'usa')
                    <div class="max-w-3xl leading-relaxed text-slate-700 [&_a]:font-bold [&_a]:text-abroad-blue [&_a]:underline">
                        <h2 class="mt-10 text-xl font-extrabold text-slate-900">তালিকা থেকে কীভাবে বাছাই করবেন</h2>
                        <ol class="mt-3 list-decimal space-y-2 pl-5">
                            <li>আগে দেখুন প্রতিষ্ঠানটি SEVP-অনুমোদিত কি না। শুধু অনুমোদিত প্রতিষ্ঠানই Form I-20 দিতে পারে, আর সেটি ছাড়া F-1 ভিসার আবেদন হয় না।</li>
                            <li>বিশ্ববিদ্যালয়ের নাম নয়, আপনার বিভাগের পাতা খুলুন। কোর্স, শিক্ষকের গবেষণা ও গত বছরের ভর্তির শর্ত সেখানেই থাকে।</li>
                            <li>টিউশনের সঙ্গে থাকা-খাওয়া ও স্বাস্থ্যবিমা মিলিয়ে মোট খরচ লিখুন। একই রাজ্যের দুটি বিশ্ববিদ্যালয়েও এই অঙ্ক অনেক আলাদা হতে পারে।</li>
                            <li>মাস্টার্স বা পিএইচডিতে টিচিং ও রিসার্চ অ্যাসিস্ট্যান্টশিপ আছে কি না বিভাগে ইমেইল করে জেনে নিন।</li>
                            <li>কঠিন, মাঝারি ও নিরাপদ, তিন ধরনের বিশ্ববিদ্যালয় মিলিয়ে আবেদনের তালিকা করুন।</li>
                        </ol>
                        <h2 class="mt-10 text-xl font-extrabold text-slate-900">আবেদনের আগে যা তৈরি রাখবেন</h2>
                        <p class="mt-3">একাডেমিক ট্রান্সক্রিপ্ট, ইংরেজি পরীক্ষার স্কোর, সুপারিশপত্র ও স্টেটমেন্ট অব পারপাস প্রায় সব বিশ্ববিদ্যালয়ে লাগে। ইংরেজি পরীক্ষার জন্য <a href="/study-abroad/ielts">IELTS গাইড</a> দেখুন। কিছু প্রোগ্রামে <a href="/study-abroad/tests">GRE বা SAT</a> চাওয়া হয়, আবার অনেক প্রোগ্রামে তা ঐচ্ছিক। ভর্তির পর আর্থিক প্রমাণের হিসাব করতে পারেন <a href="/study-abroad/tools/bank-statement-calculator">ব্যাংক স্টেটমেন্ট ক্যালকুলেটরে</a>।</p>
                        <p class="mt-3">প্রধান ইনটেক আগস্ট বা সেপ্টেম্বরে। হাতে সময় রাখতে অন্তত এক বছর আগে প্রস্তুতি শুরু করুন। মাসভিত্তিক পরিকল্পনা পাবেন <a href="/study-abroad/tools/deadline-tracker">ডেডলাইন ট্র্যাকারে</a>।</p>
                    </div>
                @endif
                @break

            @case('scholarships')
                <h2 class="text-xl font-extrabold text-slate-900">সরকারি স্কলারশিপ</h2>
                @forelse ($scholarships as $scholarship)
                    @include('seo.partials.study-scholarship', ['s' => $scholarship])
                @empty
                    <p class="mt-3 text-sm text-slate-600">বাংলাদেশিদের জন্য {{ $country['of_bn'] }} নির্দিষ্ট সরকারি স্কলারশিপ আমরা যাচাই করে পাইনি। বেশির ভাগ ফান্ডিং আসে বিশ্ববিদ্যালয়ের নিজস্ব স্কলারশিপ বা অ্যাসিস্ট্যান্টশিপ (TA/RA) থেকে — প্রতিটি বিশ্ববিদ্যালয়ের ওয়েবসাইটের "International students" ও "Funding" অংশ দেখুন।</p>
                @endforelse
                <div class="mt-6 flex flex-wrap gap-3 text-sm font-bold">
                    <a href="/study-abroad/scholarships" class="rounded-full bg-abroad-ink px-5 py-2.5 text-white hover:bg-abroad-blue">সব দেশের স্কলারশিপ →</a>
                    <a href="/study-abroad/tools/scholarship-finder" class="rounded-full border border-slate-300 px-5 py-2.5 text-slate-800 hover:border-slate-500">স্কলারশিপ ফাইন্ডার</a>
                </div>
                @break

            @case('part-time-jobs')
                <section class="rounded-2xl border border-slate-200 bg-white p-6 md:p-8">
                    <h2 class="text-xl font-extrabold text-slate-900">কাজের আইনি সীমা</h2>
                    <p class="mt-3 text-lg leading-relaxed font-semibold text-slate-900">{{ $country['work']['text'] }}</p>
                    <a href="{{ $country['work']['source'] }}" target="_blank" rel="noopener nofollow" class="mt-4 inline-block text-xs font-semibold text-slate-500 underline underline-offset-4">সূত্র: {{ $source($country['work']['source']) }} ↗</a>
                </section>
                <h2 class="mt-10 text-xl font-extrabold text-slate-900">মনে রাখবেন</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2 text-sm text-slate-700">
                    @foreach (['পার্ট-টাইম আয় দিয়ে পুরো খরচ চালানো যাবে ধরে নিয়ে আর্থিক পরিকল্পনা করবেন না।', 'অনুমোদিত সীমার বেশি কাজ করলে ভিসা বাতিল ও ভবিষ্যৎ আবেদনে সমস্যা হতে পারে।', 'নগদে "কাগজ ছাড়া" কাজের প্রস্তাব এড়িয়ে চলুন; বৈধ কাজে কর নম্বর ও চুক্তি থাকে।', 'আপনার ভিসা/অনুমতিপত্রে কাজের শর্ত লেখা থাকে — সেটিই চূড়ান্ত।'] as $tip)
                        <li class="rounded-xl bg-white p-4 ring-1 ring-slate-200">{{ $tip }}</li>
                    @endforeach
                </ul>
                @break

            @case('pr-pathway')
                <div class="space-y-4">
                    @foreach ($country['pr'] as [$label, $text, $url])
                        <section class="rounded-2xl border border-slate-200 bg-white p-6">
                            <h2 class="text-lg font-extrabold text-slate-900">{{ Bangla::digits((string) $loop->iteration) }}. {{ $label }}</h2>
                            <p class="mt-2 leading-relaxed text-slate-700">{{ $text }}</p>
                            <a href="{{ $url }}" target="_blank" rel="noopener nofollow" class="mt-3 inline-block text-xs font-semibold text-slate-500 underline underline-offset-4">সূত্র: {{ $source($url) }} ↗</a>
                        </section>
                    @endforeach
                </div>
                <p class="mt-4 text-sm text-slate-600">স্থায়ী বসবাসের শর্ত (পয়েন্ট, ভাষা, কাজের অভিজ্ঞতা) প্রায়ই বদলায়; সিদ্ধান্ত নেওয়ার আগে অফিসিয়াল পাতা দেখুন।</p>
                @break
        @endswitch
    </div>

    @include('seo.partials.study-disclaimer')
    @include('seo.partials.study-faq')

    <p class="mt-10 text-sm"><a href="/study-abroad/{{ $country['slug'] }}" class="font-bold text-slate-900 underline underline-offset-4">← {{ $country['in_bn'] }} উচ্চশিক্ষার সম্পূর্ণ গাইড</a></p>
</div>
