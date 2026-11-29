<div class="mx-auto max-w-6xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.45rem] leading-tight font-extrabold md:text-[1.9rem]">BCS Topic Frequency Map (10th – 50th BCS Analysis)</h1>
    <p class="mt-2 text-sm text-muted-foreground">
        Data analysis of {{ number_format($summary['total_questions'] ?? 0) }} real BCS preliminary questions across {{ $summary['total_papers'] ?? 41 }} BCS papers and {{ $summary['total_topics'] ?? 131 }} topics.
    </p>
</div>
