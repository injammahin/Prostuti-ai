<x-filament-panels::page>
    <div class="space-y-6" wire:poll.30s>
        {{-- Range Switcher --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 dark:border-white/10 dark:bg-gray-900">
                @foreach ([1 => 'Today', 7 => 'Last 7 days', 30 => 'Last 30 days'] as $val => $label)
                    <button
                        type="button"
                        wire:click="setRange({{ $val }})"
                        class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition {{ $days === $val ? 'bg-primary-600 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <span class="text-xs text-gray-500 dark:text-gray-400">
                Auto-refreshes every 30s · Admin &amp; test accounts excluded
            </span>
        </div>

        {{-- KPI Strip --}}
        <div class="pa-strip is-compact">
            @foreach ($kpis as $label => $value)
                <div class="pa-cell">
                    <span class="pa-cell-text">
                        <span class="pa-cell-value">{{ $value }}</span>
                        <span class="pa-cell-label">{{ $label }}</span>
                    </span>
                </div>
            @endforeach
        </div>

        {{-- Daily Traffic & Peak Hours Charts --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-filament::section heading="Daily traffic trend" description="Page views (light) and unique visitors (dark) per day">
                <div class="flex h-48 items-end gap-1.5 pt-4">
                    @foreach ($dailyTrend as $day)
                        @php
                            $viewPct = round($day['views'] / $maxTrendViews * 100);
                            $visPct = round($day['visitors'] / $maxTrendViews * 100);
                        @endphp
                        <div class="group flex flex-1 flex-col items-center gap-1.5" title="{{ $day['label'] }}: {{ $day['visitors'] }} visitors, {{ $day['views'] }} views">
                            <span class="text-[10px] font-semibold text-gray-500 opacity-0 transition group-hover:opacity-100 dark:text-gray-400">
                                {{ $day['visitors'] }}
                            </span>
                            <div class="relative flex h-32 w-full items-end justify-center rounded-md bg-gray-100/80 dark:bg-white/5">
                                <div class="w-full rounded-md bg-primary-200 transition-all dark:bg-primary-900/60" style="height: {{ max($viewPct, $day['views'] > 0 ? 6 : 0) }}%;"></div>
                                <div class="absolute bottom-0 w-2/3 rounded-md bg-primary-600 transition-all dark:bg-primary-500" style="height: {{ max($visPct, $day['visitors'] > 0 ? 4 : 0) }}%;"></div>
                            </div>
                            <span class="text-[10px] text-gray-500 dark:text-gray-400">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            <x-filament::section heading="Peak hours (Bangladesh time)" description="When visitors are most active on your website">
                <div class="flex h-48 items-end gap-1 pt-4">
                    @foreach ($hours as $hr => $cnt)
                        @php $hrPct = round($cnt / $maxHourViews * 100); @endphp
                        <div class="group flex flex-1 flex-col items-center gap-1.5" title="{{ str_pad((string) $hr, 2, '0', STR_PAD_LEFT) }}:00 — {{ $cnt }} page views">
                            <span class="text-[9px] font-semibold text-gray-500 opacity-0 transition group-hover:opacity-100">
                                {{ $cnt }}
                            </span>
                            <div class="flex h-32 w-full items-end rounded-sm bg-gray-100/80 dark:bg-white/5">
                                <div class="w-full rounded-sm {{ $cnt === $maxHourViews && $cnt > 0 ? 'bg-amber-500' : 'bg-emerald-500/80' }} transition-all" style="height: {{ max($hrPct, $cnt > 0 ? 6 : 0) }}%;"></div>
                            </div>
                            <span class="text-[9px] text-gray-500 dark:text-gray-400">
                                {{ $hr % 4 === 0 ? str_pad((string) $hr, 2, '0', STR_PAD_LEFT) : '' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        </div>

        {{-- Entry Pages vs Drop-Off / Exit Pages --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-filament::section heading="Where visitors land first (Entry pages)" description="First page opened when arriving on bd3schools">
                <div class="pa-bars">
                    @forelse ($entryPages as $p)
                        <div class="pa-bar-row">
                            <span class="pa-bar-name" title="{{ $p->path }}">{{ $p->path }}</span>
                            <span class="pa-bar-value">{{ number_format($p->visitors) }} <span class="pa-bar-note">visitors</span></span>
                            <span class="pa-bar-track"><span class="pa-bar-fill" style="width: {{ round($p->visitors / $maxEntry * 100) }}%;"></span></span>
                        </div>
                    @empty
                        <p class="pa-empty">No entry data in this range yet.</p>
                    @endforelse
                </div>
            </x-filament::section>

            <x-filament::section heading="Where visitors stop / drop off (Exit pages)" description="Last page visited before leaving the site">
                <div class="pa-bars">
                    @forelse ($dropOffPages as $p)
                        <div class="pa-bar-row">
                            <span class="pa-bar-name" title="{{ $p->path }}">{{ $p->path }}</span>
                            <span class="pa-bar-value">{{ number_format($p->visitors) }} <span class="pa-bar-note">exits</span></span>
                            <span class="pa-bar-track"><span class="pa-bar-fill" style="background: #ef4444; width: {{ round($p->visitors / $maxDrop * 100) }}%;"></span></span>
                        </div>
                    @empty
                        <p class="pa-empty">No drop-off data in this range yet.</p>
                    @endforelse
                </div>
            </x-filament::section>
        </div>

        {{-- Most Visited Pages + Sources / Devices / Browsers --}}
        <x-filament::section heading="Most visited pages, sources &amp; devices" description="Complete breakdown across the selected time range">
            <div class="pa-split">
                <div class="pa-bars" style="grid-column: span 2 / span 2; min-width: 0;">
                    @forelse ($topPages as $page)
                        <div class="pa-bar-row">
                            <span class="pa-bar-name" title="{{ $page->path }}">{{ $page->path }}</span>
                            <span class="pa-bar-value">
                                {{ number_format($page->views) }} <span class="pa-bar-note">views · {{ number_format($page->visitors) }} people</span>
                            </span>
                            <span class="pa-bar-track"><span class="pa-bar-fill" style="width: {{ round($page->views / $maxTopViews * 100) }}%;"></span></span>
                        </div>
                    @empty
                        <p class="pa-empty">No visits recorded in this range.</p>
                    @endforelse
                </div>

                <div class="pa-list">
                    <p class="pa-list-title">Came from</p>
                    @forelse ($sources as $source)
                        <div class="pa-list-row">
                            <span class="pa-list-name" title="{{ $source->source_name }}">{{ $source->source_name }}</span>
                            <span class="pa-list-value">{{ number_format($source->visitors) }}</span>
                        </div>
                    @empty
                        <p class="pa-empty">No sources yet.</p>
                    @endforelse

                    <p class="pa-list-title mt-5">Devices</p>
                    @foreach (['mobile' => 'Mobile', 'desktop' => 'Desktop', 'tablet' => 'Tablet'] as $key => $label)
                        <div class="pa-list-row">
                            <span class="pa-list-name">{{ $label }}</span>
                            <span class="pa-list-value">{{ round((int) ($devices[$key] ?? 0) / $deviceTotal * 100) }}%</span>
                        </div>
                    @endforeach
                </div>

                <div class="pa-list">
                    <p class="pa-list-title">Browsers</p>
                    @forelse ($browsers as $b)
                        <div class="pa-list-row">
                            <span class="pa-list-name">{{ $b->browser_name }}</span>
                            <span class="pa-list-value">{{ round($b->visitors / $browserTotal * 100) }}%</span>
                        </div>
                    @empty
                        <p class="pa-empty">No browser data.</p>
                    @endforelse
                </div>
            </div>
        </x-filament::section>

        {{-- Recent Visitor Journeys --}}
        <x-filament::section heading="Recent visitor journeys" description="Actual step-by-step paths of your latest 10 visitors (see exactly where they start and stop)">
            <div class="divide-y divide-gray-200 dark:divide-white/10">
                @forelse ($journeys as $j)
                    <div class="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 md:flex-row md:items-center md:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 font-semibold {{ $j['signed_in'] ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300' }}">
                                    {{ $j['who'] }}
                                </span>
                                <span class="text-gray-500 dark:text-gray-400">
                                    {{ $j['device'] }} · {{ $j['browser'] }} · via {{ $j['source'] }} · {{ $j['pages_count'] }} {{ $j['pages_count'] === 1 ? 'page' : 'pages' }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                @foreach ($j['paths'] as $idx => $p)
                                    @if ($idx > 0)
                                        <span class="text-gray-400">→</span>
                                    @endif
                                    <code class="rounded bg-gray-100 px-1.5 py-0.5 text-[11px] text-gray-800 dark:bg-white/10 dark:text-gray-200">{{ $p }}</code>
                                @endforeach
                                @if ($j['extra_steps'] > 0)
                                    <span class="text-[11px] text-gray-500">+{{ $j['extra_steps'] }} more</span>
                                @endif
                            </div>
                        </div>
                        <div class="shrink-0 text-right text-xs">
                            <p class="font-medium text-rose-600 dark:text-rose-400">Stopped at <code>{{ $j['dropped_at'] }}</code></p>
                            <p class="text-gray-400">{{ $j['last_seen'] }}</p>
                        </div>
                    </div>
                @empty
                    <p class="pa-empty">No visitor journeys recorded in this range yet.</p>
                @endforelse
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
