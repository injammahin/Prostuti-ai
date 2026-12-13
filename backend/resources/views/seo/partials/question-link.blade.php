<li class="card p-4">
    <a href="{{ $other['path'] }}" class="font-semibold text-primary">{{ $other['title'] }}</a>
    @if ($other['answer'])<p class="mt-1 text-sm"><span class="font-semibold text-success-ink">উত্তর:</span> {{ $other['answer'] }}</p>@endif
    @if ($other['note'])<p class="mt-1 text-sm leading-relaxed text-muted-foreground">{{ $other['note'] }}</p>@endif
</li>
