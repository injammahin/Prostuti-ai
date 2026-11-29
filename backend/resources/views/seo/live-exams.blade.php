<div class="mx-auto max-w-5xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.45rem] leading-tight font-extrabold md:text-[1.9rem]">Weekly Free Live Exams &amp; National Rank</h1>
    <p class="mt-2 text-sm text-muted-foreground">
        Register free for bd3schools weekly BCS, Bank, NSI, Petrobangla, and Primary live exams. Receive email reminders and your national rank card.
    </p>
    <ul class="mt-6 space-y-3">
        @foreach ($liveExams as $exam)
            <li class="rounded-xl border p-4">
                <a href="/live-exam/{{ $exam->slug }}" class="text-base font-bold text-primary hover:underline">{{ $exam->title }}</a>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ $exam->starts_at?->copy()->timezone('Asia/Dhaka')->format('D, d M Y · g:i A') }} (BD Time)
                </p>
            </li>
        @endforeach
    </ul>
</div>
