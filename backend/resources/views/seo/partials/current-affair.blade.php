<li id="ca-{{ $item->id }}" class="card p-4">
    <h3 class="leading-snug font-semibold"><a href="{{ $item->path() }}" class="hover:text-primary">{{ $number }}. {{ $item->question }}</a></h3>
    <p class="mt-1.5 font-semibold text-success-ink">উত্তর: {{ $item->answer }}</p>
    @if ($withDetail ?? true)
        <p class="mt-1.5 text-sm leading-relaxed text-muted-foreground">{{ $item->detail }}</p>
    @endif
</li>
