<section class="mt-12">
    <h2 class="text-xl font-extrabold text-slate-900 md:text-2xl">সাধারণ প্রশ্ন (FAQ)</h2>
    <div class="mt-5 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
        @foreach ($faq as [$question, $answer])
            <details class="group p-5" @if ($loop->first) open @endif>
                <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-bold text-slate-900">
                    <h3>{{ $question }}</h3>
                    <span class="mt-0.5 text-slate-400 transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $answer }}</p>
            </details>
        @endforeach
    </div>
</section>
