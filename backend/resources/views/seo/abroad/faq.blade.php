<section id="faq" class="mx-auto max-w-6xl scroll-mt-20 px-4 pt-16">
    <h2 class="text-2xl font-extrabold tracking-tight md:text-3xl">{{ $t('Common questions') }}</h2>
    <div class="mt-6 divide-y divide-slate-200 border-y border-slate-200">
        @foreach ($faq as [$question, $answer])
            <details class="group" @if ($loop->first) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 py-5 text-lg font-bold [&::-webkit-details-marker]:hidden">{{ $question }}<span class="text-2xl font-light text-abroad-blue transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                <p class="max-w-3xl pb-6 leading-relaxed text-slate-700">{{ $answer }}</p>
            </details>
        @endforeach
    </div>
</section>
