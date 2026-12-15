<x-filament-widgets::widget>
    <x-filament::section heading="Visitor journey" description="Last 30 days, as a share of all visitors">
        <x-slot name="afterHeader">
            <span class="pa-chip">{{ number_format($subscribers) }} new email {{ \Illuminate\Support\Str::plural('subscriber', $subscribers) }}</span>
        </x-slot>

        <div class="pa-bars">
            @foreach ($steps as [$label, $count, $hint, $share])
                <div class="pa-bar-row" style="row-gap: .35rem;">
                    <span class="pa-bar-name">{{ $label }}</span>
                    <span class="pa-bar-value">{{ number_format($count) }} <span class="pa-bar-note">{{ $share }}%</span></span>
                    <span class="pa-bar-track" style="height: 10px;"><span class="pa-bar-fill" style="width: {{ max(1, $share) }}%; background: {{ ['#0f2a55', '#1b63a8', '#4a90d9', '#14b8a6', '#f5b83d'][$loop->index] }};"></span></span>
                    <span class="pa-bar-note" style="grid-column: 1 / -1;">{{ $hint }}</span>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
