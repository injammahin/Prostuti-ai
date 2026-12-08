{{-- Common questions, open by default so readers and search engines see the answers. --}}
<section class="mt-12">
    <h2 class="text-xl font-extrabold md:text-2xl">সাধারণ জিজ্ঞাসা</h2>
    <div class="mt-4 space-y-3">
        @foreach ($faq as [$question, $answer])
            <details class="card group p-5 [&_summary::-webkit-details-marker]:hidden" @if ($loop->first) open @endif>
                <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-bold">
                    <span>{{ $question }}</span>
                    <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-primary/10 text-sm text-primary transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 leading-relaxed text-muted-foreground">{{ $answer }}</p>
            </details>
        @endforeach
    </div>
</section>
