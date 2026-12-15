{{-- Text under the bank statement calculator. Every amount comes from the same checked data as the calculator. --}}
@php
    $by = collect($props['countries'])->keyBy('slug');
    $money = fn (int $amount): string => number_format($amount);
    $canada = $by['canada'];
    $uk = $by['uk'];
    $london = $uk['monthly']['london'] * $uk['months'];
    $outside = $uk['monthly']['outside'] * $uk['months'];
    $h2 = 'mt-10 text-xl font-extrabold text-slate-900';
    $faq = [
        ['ব্যাংক স্টেটমেন্ট আর ব্যাংক সলভেন্সি কি এক?', 'না। স্টেটমেন্টে নির্দিষ্ট সময়ের প্রতিটি লেনদেন ও ব্যালান্স থাকে। সলভেন্সি সার্টিফিকেট হলো ব্যাংকের একটি চিঠি, যেখানে নির্দিষ্ট দিনে হিসাবে কত টাকা আছে তা লেখা থাকে। অনেক আবেদনে দুটিই চাওয়া হয়, তাই আপনার দেশের অফিসিয়াল তালিকা দেখে নিন।'],
        ['টাকা কি বাবা-মায়ের হিসাবে থাকলে চলবে?', 'অনেক দেশে চলে, তবে সম্পর্কের প্রমাণ ও স্পন্সরের সম্মতিপত্র লাগে। কার হিসাব গ্রহণযোগ্য তা প্রতিটি দেশের নিয়মে আলাদা করে লেখা থাকে।'],
        ['আবেদনের ঠিক আগে বড় অঙ্ক জমা দিলে কী সমস্যা?', 'ভিসা কর্মকর্তা টাকার উৎস জানতে চান। হঠাৎ জমা পড়া বড় অঙ্কের ব্যাখ্যা না থাকলে সেটি ধার করা টাকা বলে মনে হতে পারে। উৎসের কাগজ, যেমন জমি বিক্রির দলিল বা এফডিআর ভাঙানোর রসিদ, সঙ্গে রাখুন।'],
        ['টিউশন ফি আগে দিলে কি কম টাকা দেখালেই হবে?', 'সাধারণত পরিশোধ করা টিউশন মোট অঙ্ক থেকে বাদ যায়, যদি বিশ্ববিদ্যালয়ের রসিদ বা অফিসিয়াল চিঠিতে তা লেখা থাকে। থাকা-খাওয়ার নির্ধারিত অঙ্ক তবু দেখাতে হয়।'],
    ];
@endphp
<div class="max-w-3xl leading-relaxed text-slate-700 [&_a]:font-bold [&_a]:text-abroad-blue [&_a]:underline">
    <h2 class="{{ $h2 }}">হিসাবটি কীভাবে হয়</h2>
    <p class="mt-3">প্রায় সব দেশের হিসাব একই রকম: প্রথম বছরের বাকি টিউশন ফি, তার সঙ্গে থাকা-খাওয়ার নির্ধারিত অঙ্ক। টিউশন ফি লেখা থাকে আপনার অফার লেটারে। থাকা-খাওয়ার অঙ্ক কানাডা ও যুক্তরাজ্য নিজেরাই ঠিক করে দেয়। যুক্তরাষ্ট্রে আলাদা কোনো সরকারি অঙ্ক নেই, সেখানে বিশ্ববিদ্যালয়ের দেওয়া Form I-20-এ লেখা মোট খরচই ভিত্তি।</p>

    <h2 class="{{ $h2 }}">দেশ অনুযায়ী থাকা-খাওয়ার অঙ্ক</h2>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full border-collapse text-sm">
            <thead><tr class="bg-slate-100 text-left"><th class="border border-slate-200 px-3 py-2">দেশ</th><th class="border border-slate-200 px-3 py-2">যে অঙ্ক দেখাতে হয় (টিউশন বাদে)</th><th class="border border-slate-200 px-3 py-2">সূত্র</th></tr></thead>
            <tbody>
                <tr><td class="border border-slate-200 px-3 py-2"><a href="/study-abroad/canada">কানাডা</a></td><td class="border border-slate-200 px-3 py-2">বছরে CAD {{ $money($canada['living_year']) }} (১ জন, কুইবেকের বাইরে)</td><td class="border border-slate-200 px-3 py-2"><a href="{{ $canada['source'] }}" target="_blank" rel="noopener nofollow">canada.ca</a></td></tr>
                <tr><td class="border border-slate-200 px-3 py-2"><a href="/study-abroad/uk">যুক্তরাজ্য (লন্ডন)</a></td><td class="border border-slate-200 px-3 py-2">£{{ $money($uk['monthly']['london']) }} × {{ $uk['months'] }} মাস = £{{ $money($london) }}</td><td class="border border-slate-200 px-3 py-2" rowspan="2"><a href="https://www.gov.uk/student-visa/money" target="_blank" rel="noopener nofollow">gov.uk</a></td></tr>
                <tr><td class="border border-slate-200 px-3 py-2">যুক্তরাজ্য (লন্ডনের বাইরে)</td><td class="border border-slate-200 px-3 py-2">£{{ $money($uk['monthly']['outside']) }} × {{ $uk['months'] }} মাস = £{{ $money($outside) }}</td></tr>
                <tr><td class="border border-slate-200 px-3 py-2"><a href="/study-abroad/usa">যুক্তরাষ্ট্র</a></td><td class="border border-slate-200 px-3 py-2">Form I-20-এ লেখা মোট খরচ</td><td class="border border-slate-200 px-3 py-2"><a href="https://studyinthestates.dhs.gov" target="_blank" rel="noopener nofollow">dhs.gov</a></td></tr>
            </tbody>
        </table>
    </div>

    <h2 class="{{ $h2 }}">একটি উদাহরণ</h2>
    <p class="mt-3">ধরুন, লন্ডনের বাইরের একটি বিশ্ববিদ্যালয়ে এক বছরের মাস্টার্সের টিউশন £15,000 এবং আপনি £5,000 আগেই দিয়েছেন। বাকি টিউশন £10,000। এর সঙ্গে {{ $uk['months'] }} মাসের থাকা-খাওয়ার £{{ $money($outside) }} যোগ করলে দেখাতে হবে £{{ $money(10000 + $outside) }}। টিউশনের অঙ্কটি শুধু উদাহরণ, আপনার অফার লেটারের অঙ্ক বসিয়ে ওপরের ক্যালকুলেটরে হিসাব করুন।</p>

    <h2 class="{{ $h2 }}">স্টেটমেন্ট জমা দেওয়ার আগে মিলিয়ে নিন</h2>
    <ul class="mt-3 list-disc space-y-2 pl-5">
        <li>যুক্তরাজ্যের আবেদনে সাধারণত টাকাটি টানা ২৮ দিন হিসাবে থাকতে হয়, এক দিনের জন্যও কমলে চলে না।</li>
        <li>স্টেটমেন্টে হিসাবধারীর নাম পাসপোর্টের বানানের সঙ্গে মিলছে কি না দেখুন।</li>
        <li>ব্যাংকের সিল, স্বাক্ষর ও যোগাযোগের নম্বর আছে কি না দেখুন।</li>
        <li>বিনিময় হার বদলায়। অঙ্কটি ঠিক সীমায় না রেখে কিছু বাড়তি রাখুন।</li>
        <li>এজেন্টের সাজানো বা ভুয়া স্টেটমেন্ট কখনো দেবেন না। ধরা পড়লে আবেদন বাতিলের সঙ্গে দীর্ঘ নিষেধাজ্ঞাও আসতে পারে।</li>
    </ul>

    <h2 class="{{ $h2 }}">সাধারণ প্রশ্ন</h2>
    <dl class="mt-3 space-y-4">@foreach ($faq as [$question, $answer])<div><dt class="font-bold text-slate-900">{{ $question }}</dt><dd class="mt-1">{{ $answer }}</dd></div>@endforeach</dl>

    <h2 class="{{ $h2 }}">এরপর যা দেখবেন</h2>
    <p class="mt-3">বিশ্ববিদ্যালয় এখনো ঠিক না হলে <a href="/study-abroad/usa/universities">যুক্তরাষ্ট্রের বিশ্ববিদ্যালয়ের তালিকা</a> দেখুন। ইংরেজি পরীক্ষা বাকি থাকলে পড়ুন <a href="/study-abroad/ielts">IELTS গাইড</a>। মোট খরচ টাকায় জানতে ব্যবহার করুন <a href="/study-abroad/tools/cost-calculator">খরচ ক্যালকুলেটর</a>। আর্থিক প্রমাণ নিয়ে বিস্তারিত ইংরেজি লেখা আছে <a href="/study-abroad/en/guides/proof-of-funds-for-a-student-visa">এখানে</a>।</p>
</div>
