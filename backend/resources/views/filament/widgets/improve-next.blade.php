<x-filament-widgets::widget>
    <x-filament::section heading="What to improve next" description="What your visitors are telling you, most important first">
        @if ($tasks)
            <div style="display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1.5rem;">
                @foreach ($tasks as [$label, $count, $url])
                    <a href="{{ $url }}" wire:navigate class="pa-chip is-warning">{{ number_format($count) }} · {{ $label }}</a>
                @endforeach
            </div>
        @endif

        <div style="display: grid; gap: 2rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));">
            <div style="min-width: 0;">
                <p class="pa-list-title">Pages people leave from</p>
                <p class="pa-bar-note" style="margin: .25rem 0 1rem;">Share of visitors who saw only this page. Add links to related pages.</p>
                <div class="pa-bars">
                    @forelse ($leaving as $page)
                        <a href="{{ $page['path'] }}" target="_blank" rel="noopener" class="pa-bar-row">
                            <span class="pa-bar-name" title="{{ $page['path'] }}">{{ $page['path'] }}</span>
                            <span class="pa-bar-value">{{ $page['share'] }}% <span class="pa-bar-note">of {{ number_format($page['visitors']) }}</span></span>
                            <span class="pa-bar-track"><span class="pa-bar-fill" style="width: {{ max(2, $page['share']) }}%; background: {{ $page['share'] >= 70 ? '#e11d48' : ($page['share'] >= 40 ? '#f59e0b' : '#14b8a6') }};"></span></span>
                        </a>
                    @empty
                        <p class="pa-empty">Not enough visits yet. A page appears here after 10 visitors.</p>
                    @endforelse
                </div>
            </div>

            <div style="min-width: 0;">
                <p class="pa-list-title">Searches that found nothing</p>
                <p class="pa-bar-note" style="margin: .25rem 0 1rem;">Write about these first. People already want them. <a href="{{ $searchUrl }}" wire:navigate style="text-decoration: underline;">All searches</a></p>
                <div class="pa-bars">
                    @php $most = max(1, (int) collect($searches)->max('times')); @endphp
                    @forelse ($searches as $search)
                        <div class="pa-bar-row">
                            <span class="pa-bar-name" title="{{ $search['query'] }}">{{ $search['query'] }}</span>
                            <span class="pa-bar-value">{{ number_format($search['times']) }} <span class="pa-bar-note">{{ \Illuminate\Support\Str::plural('time', $search['times']) }}</span></span>
                            <span class="pa-bar-track"><span class="pa-bar-fill" style="width: {{ max(4, round($search['times'] / $most * 100)) }}%;"></span></span>
                        </div>
                    @empty
                        <p class="pa-empty">Every search in the last 30 days found something.</p>
                    @endforelse
                </div>
            </div>

            <div style="min-width: 0;">
                <p class="pa-list-title">Pages voted not helpful</p>
                <p class="pa-bar-note" style="margin: .25rem 0 1rem;">Last 90 days. <a href="{{ $feedbackUrl }}" wire:navigate style="text-decoration: underline;">Read what they wrote</a></p>
                <div class="pa-bars">
                    @forelse ($unhelpful as $page)
                        <a href="{{ $page['path'] }}" target="_blank" rel="noopener" class="pa-bar-row">
                            <span class="pa-bar-name" title="{{ $page['path'] }}">{{ $page['path'] }}</span>
                            <span class="pa-bar-value">{{ number_format($page['no']) }} no <span class="pa-bar-note">{{ $page['share'] }}% of votes</span></span>
                            <span class="pa-bar-track"><span class="pa-bar-fill" style="width: {{ max(4, $page['share']) }}%; background: #e11d48;"></span></span>
                        </a>
                    @empty
                        <p class="pa-empty">No page has a "not helpful" vote.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
