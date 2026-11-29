<div class="mx-auto max-w-4xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.45rem] leading-tight font-extrabold md:text-[1.9rem]">{{ $exam->title }}</h1>
    <p class="mt-2 text-sm text-muted-foreground">
        {{ $exam->description ?: 'Free national live exam on bd3schools. Register free with your email, get a 1-hour reminder before start, and receive your national rank card.' }}
    </p>
    <p class="mt-3 text-sm font-semibold">
        Exam Time: {{ $exam->starts_at?->copy()->timezone('Asia/Dhaka')->format('l, d M Y · g:i A') }} (BD Time)
        @if ($exam->modelTest)
            · {{ $exam->modelTest->total_questions }} Questions · {{ (int) $exam->modelTest->total_marks }} Marks · {{ $exam->modelTest->duration_minutes }} Minutes
        @endif
    </p>
</div>
