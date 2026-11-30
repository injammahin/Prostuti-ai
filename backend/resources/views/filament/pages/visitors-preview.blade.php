<x-filament-panels::page>
    <style>
        .vp-wrap { display: flex; flex-direction: column; gap: 1.25rem; }
        .vp-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .vp-tabs { display: inline-flex; gap: 0.25rem; padding: 0.25rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.28); background: #fff; }
        .dark .vp-tabs { background: rgba(255,255,255,0.04); border-color: rgba(255,255,255,0.12); }
        .vp-tab { border: 0; background: transparent; padding: 0.4rem 0.85rem; border-radius: 0.55rem; font-size: 0.75rem; font-weight: 600; color: #64748b; cursor: pointer; transition: all .15s; }
        .vp-tab:hover { color: #0f172a; }
        .dark .vp-tab:hover { color: #f8fafc; }
        .vp-tab.is-active { background: #1d4ed8; color: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.12); }
        .vp-note { font-size: 0.75rem; color: #64748b; }

        .vp-grid-2 { display: grid; grid-template-columns: 1fr; gap: 1.25rem; }
        @media (min-width: 1024px) { .vp-grid-2 { grid-template-columns: 1fr 1fr; } }

        /* Vertical bar chart */
        .vp-vchart { display: flex; align-items: flex-end; gap: 6px; height: 195px; padding: 2rem 0.25rem 0; border-bottom: 1px solid rgba(148,163,184,0.25); }
        .vp-vcol { position: relative; flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; justify-content: flex-end; cursor: pointer; }
        .vp-vtrack { position: relative; width: 100%; height: 135px; display: flex; align-items: flex-end; justify-content: center; border-radius: 6px 6px 2px 2px; background: rgba(148,163,184,0.12); overflow: hidden; transition: background .15s; }
        .vp-vcol:hover .vp-vtrack { background: rgba(59,130,246,0.14); }
        .vp-tip { pointer-events: none; position: absolute; bottom: calc(100% - 14px); left: 50%; transform: translate(-50%, 4px); opacity: 0; z-index: 30; white-space: nowrap; padding: 0.32rem 0.55rem; border-radius: 0.45rem; background: #0f172a; color: #f8fafc; font-size: 11px; font-weight: 600; box-shadow: 0 8px 20px rgba(15,23,42,0.28); transition: opacity .12s ease, transform .12s ease; }
        .vp-tip::after { content: ""; position: absolute; top: 100%; left: 50%; transform: translateX(-50%); border: 5px solid transparent; border-top-color: #0f172a; }
        .vp-vcol:hover .vp-tip, .vp-donut-row:hover .vp-tip { opacity: 1; transform: translate(-50%, 0); }
        .vp-donut-row { position: relative; cursor: pointer; }
        .vp-vbar-bg { position: absolute; bottom: 0; left: 0; right: 0; background: rgba(59,130,246,0.28); border-radius: 6px 6px 0 0; transition: height .3s; }
        .vp-vbar-fg { position: relative; width: 58%; background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%); border-radius: 4px 4px 0 0; transition: height .3s; }
        .vp-vbar-hour { width: 100%; background: linear-gradient(180deg, #10b981 0%, #059669 100%); border-radius: 4px 4px 0 0; transition: height .3s; }
        .vp-vbar-hour.is-peak { background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%); }
        .vp-vtop { font-size: 10px; font-weight: 700; color: #475569; line-height: 1; }
        .dark .vp-vtop { color: #cbd5e1; }
        .vp-vlbl { font-size: 10px; color: #64748b; white-space: nowrap; height: 14px; line-height: 14px; }
        .vp-legend { display: flex; gap: 1rem; margin-top: 0.65rem; font-size: 0.72rem; color: #64748b; }
        .vp-dot { display: inline-block; width: 9px; height: 9px; border-radius: 99px; margin-right: 5px; vertical-align: middle; }

        /* Donut charts */
        .vp-donuts { display: grid; grid-template-columns: 1fr; gap: 1.25rem; }
        @media (min-width: 640px) { .vp-donuts { grid-template-columns: 1fr 1fr; } }
        .vp-donut-card { display: flex; align-items: center; gap: 1rem; padding: 0.75rem; border-radius: 0.75rem; border: 1px solid rgba(148,163,184,0.2); background: rgba(148,163,184,0.04); }
        .vp-donut-list { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 0.4rem; }
        .vp-donut-row { display: flex; align-items: center; justify-content: space-between; font-size: 0.78rem; gap: 0.5rem; }
        .vp-donut-name { display: flex; align-items: center; gap: 0.4rem; font-weight: 600; color: #334155; }
        .dark .vp-donut-name { color: #e2e8f0; }
        .vp-donut-val { font-weight: 700; font-variant-numeric: tabular-nums; color: #0f172a; }
        .dark .vp-donut-val { color: #f8fafc; }

        /* Journeys */
        .vp-journeys { display: flex; flex-direction: column; gap: 0.65rem; }
        .vp-jcard { display: flex; flex-direction: column; gap: 0.55rem; padding: 0.85rem 1rem; border-radius: 0.85rem; border: 1px solid rgba(148,163,184,0.22); background: rgba(148,163,184,0.03); }
        @media (min-width: 768px) { .vp-jcard { flex-direction: row; align-items: center; justify-content: space-between; } }
        .vp-jmeta { display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem; font-size: 0.75rem; color: #64748b; }
        .vp-badge { display: inline-flex; align-items: center; padding: 0.15rem 0.55rem; border-radius: 999px; font-size: 0.7rem; font-weight: 700; background: rgba(100,116,139,0.14); color: #334155; }
        .vp-badge.is-user { background: rgba(16,185,129,0.16); color: #047857; }
        .dark .vp-badge { background: rgba(255,255,255,0.12); color: #e2e8f0; }
        .dark .vp-badge.is-user { background: rgba(16,185,129,0.22); color: #6ee7b7; }
        .vp-jpath { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem; margin-top: 0.35rem; }
        .vp-step { display: inline-block; padding: 0.18rem 0.5rem; border-radius: 0.4rem; font-family: ui-monospace, monospace; font-size: 0.72rem; background: rgba(37,99,235,0.09); color: #1e40af; border: 1px solid rgba(37,99,235,0.18); }
        .dark .vp-step { background: rgba(59,130,246,0.16); color: #93c5fd; border-color: rgba(59,130,246,0.28); }
        .vp-arrow { color: #94a3b8; font-size: 0.75rem; }
        .vp-jright { text-align: left; flex-shrink: 0; }
        @media (min-width: 768px) { .vp-jright { text-align: right; } }
        .vp-drop { font-size: 0.74rem; font-weight: 600; color: #dc2626; }
        .dark .vp-drop { color: #f87171; }
        .vp-time { font-size: 0.7rem; color: #94a3b8; margin-top: 2px; }
    </style>

    <div class="vp-wrap" wire:poll.30s>
        {{-- Range Switcher --}}
        <div class="vp-toolbar">
            <div class="vp-tabs">
                @foreach ([1 => 'Today', 7 => 'Last 7 days', 30 => 'Last 30 days'] as $val => $label)
                    <button
                        type="button"
                        wire:click="setRange({{ $val }})"
                        class="vp-tab {{ $days === $val ? 'is-active' : '' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <span class="vp-note">Auto-refreshes every 30s · Admin &amp; test accounts excluded</span>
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

        {{-- Daily Traffic Bar Chart + Peak Hours Bar Chart --}}
        <div class="vp-grid-2">
            <x-filament::section heading="Daily traffic trend" description="Page views (light blue) vs unique visitors (deep blue)">
                <div class="vp-vchart">
                    @foreach ($dailyTrend as $day)
                        @php
                            $viewPct = $day['views'] > 0 ? max(8, round($day['views'] / $maxTrendViews * 100)) : 0;
                            $visPct = $day['visitors'] > 0 ? max(6, round($day['visitors'] / $maxTrendViews * 100)) : 0;
                        @endphp
                        <div class="vp-vcol">
                            <div class="vp-tip">{{ $day['label'] }} · {{ number_format($day['visitors']) }} visitors · {{ number_format($day['views']) }} views</div>
                            <span class="vp-vtop">{{ $day['visitors'] }}</span>
                            <div class="vp-vtrack">
                                <div class="vp-vbar-bg" style="height: {{ $viewPct }}%;"></div>
                                <div class="vp-vbar-fg" style="height: {{ $visPct }}%;"></div>
                            </div>
                            <span class="vp-vlbl">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="vp-legend">
                    <span><span class="vp-dot" style="background:#1d4ed8;"></span>Unique visitors</span>
                    <span><span class="vp-dot" style="background:rgba(59,130,246,0.35);"></span>Total page views</span>
                </div>
            </x-filament::section>

            <x-filament::section heading="Peak hours (Bangladesh time)" description="When visitors are most active (peak hour in amber)">
                <div class="vp-vchart" style="gap: 3px;">
                    @foreach ($hours as $hr => $cnt)
                        @php $hrPct = $cnt > 0 ? max(8, round($cnt / $maxHourViews * 100)) : 0; @endphp
                        <div class="vp-vcol">
                            <div class="vp-tip">{{ str_pad((string) $hr, 2, '0', STR_PAD_LEFT) }}:00 · {{ number_format($cnt) }} views</div>
                            <span class="vp-vtop" style="font-size: 9px;">{{ $cnt > 0 && ($hr % 3 === 0 || $cnt === $maxHourViews) ? $cnt : '' }}</span>
                            <div class="vp-vtrack" style="border-radius: 4px 4px 2px 2px;">
                                <div class="vp-vbar-hour {{ $cnt === $maxHourViews && $cnt > 0 ? 'is-peak' : '' }}" style="height: {{ $hrPct }}%;"></div>
                            </div>
                            <span class="vp-vlbl">{{ $hr % 4 === 0 ? str_pad((string) $hr, 2, '0', STR_PAD_LEFT) : '' }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="vp-legend">
                    <span><span class="vp-dot" style="background:#f59e0b;"></span>Peak hour</span>
                    <span><span class="vp-dot" style="background:#10b981;"></span>Other active hours</span>
                </div>
            </x-filament::section>
        </div>

        {{-- Entry Pages vs Drop-Off / Exit Pages --}}
        <div class="vp-grid-2">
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

        {{-- SVG Donut Charts (Devices & Browsers) + Most Visited & Sources --}}
        @php
            $devColors = ['mobile' => '#2563eb', 'desktop' => '#10b981', 'tablet' => '#f59e0b'];
            $devItems = [
                ['key' => 'mobile', 'label' => 'Mobile', 'val' => (int) ($devices['mobile'] ?? 0), 'color' => '#2563eb'],
                ['key' => 'desktop', 'label' => 'Desktop', 'val' => (int) ($devices['desktop'] ?? 0), 'color' => '#10b981'],
                ['key' => 'tablet', 'label' => 'Tablet', 'val' => (int) ($devices['tablet'] ?? 0), 'color' => '#f59e0b'],
            ];
            $bColors = ['#6366f1', '#0ea5e9', '#10b981', '#f59e0b', '#ec4899'];
            $r = 36;
            $circ = 2 * M_PI * $r;
        @endphp

        <x-filament::section heading="Devices &amp; browsers (Donut breakdown)" description="Share of unique visitors by device type and browser">
            <div class="vp-donuts">
                {{-- Devices Donut --}}
                <div class="vp-donut-card">
                    <svg width="96" height="96" viewBox="0 0 96 96" style="flex-shrink:0;">
                        <circle cx="48" cy="48" r="{{ $r }}" fill="none" stroke="rgba(148,163,184,0.2)" stroke-width="12" />
                        @php $offset = 0; @endphp
                        @foreach ($devItems as $item)
                            @php
                                $seg = $deviceTotal > 0 ? ($item['val'] / $deviceTotal) * $circ : 0;
                            @endphp
                            @if ($seg > 0)
                                <circle
                                    cx="48" cy="48" r="{{ $r }}"
                                    fill="none"
                                    stroke="{{ $item['color'] }}"
                                    stroke-width="12"
                                    stroke-dasharray="{{ number_format($seg, 2, '.', '') }} {{ number_format($circ, 2, '.', '') }}"
                                    stroke-dashoffset="{{ number_format(-$offset, 2, '.', '') }}"
                                    transform="rotate(-90 48 48)"
                                />
                                @php $offset += $seg; @endphp
                            @endif
                        @endforeach
                        <text x="48" y="46" text-anchor="middle" font-size="13" font-weight="800" fill="currentColor">
                            {{ $deviceTotal > 0 ? round(($devices['mobile'] ?? 0) / $deviceTotal * 100) : 0 }}%
                        </text>
                        <text x="48" y="59" text-anchor="middle" font-size="9" fill="#64748b">Mobile</text>
                    </svg>
                    <div class="vp-donut-list">
                        @foreach ($devItems as $item)
                            <div class="vp-donut-row">
                                <div class="vp-tip" style="bottom: calc(100% + 6px);">{{ $item['label'] }}: {{ number_format($item['val']) }} visitors ({{ round($item['val'] / $deviceTotal * 100) }}%)</div>
                                <span class="vp-donut-name"><span class="vp-dot" style="background:{{ $item['color'] }};"></span>{{ $item['label'] }}</span>
                                <span class="vp-donut-val">{{ round($item['val'] / $deviceTotal * 100) }}% ({{ $item['val'] }})</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Browsers Donut --}}
                <div class="vp-donut-card">
                    <svg width="96" height="96" viewBox="0 0 96 96" style="flex-shrink:0;">
                        <circle cx="48" cy="48" r="{{ $r }}" fill="none" stroke="rgba(148,163,184,0.2)" stroke-width="12" />
                        @php $bOffset = 0; @endphp
                        @foreach ($browsers as $i => $b)
                            @php
                                $seg = $browserTotal > 0 ? ($b->visitors / $browserTotal) * $circ : 0;
                                $col = $bColors[$i % count($bColors)];
                            @endphp
                            @if ($seg > 0)
                                <circle
                                    cx="48" cy="48" r="{{ $r }}"
                                    fill="none"
                                    stroke="{{ $col }}"
                                    stroke-width="12"
                                    stroke-dasharray="{{ number_format($seg, 2, '.', '') }} {{ number_format($circ, 2, '.', '') }}"
                                    stroke-dashoffset="{{ number_format(-$bOffset, 2, '.', '') }}"
                                    transform="rotate(-90 48 48)"
                                />
                                @php $bOffset += $seg; @endphp
                            @endif
                        @endforeach
                        <text x="48" y="46" text-anchor="middle" font-size="12" font-weight="800" fill="currentColor">
                            {{ $browsers->first() ? round($browsers->first()->visitors / $browserTotal * 100) : 0 }}%
                        </text>
                        <text x="48" y="59" text-anchor="middle" font-size="8.5" fill="#64748b">
                            {{ $browsers->first()->browser_name ?? 'Browser' }}
                        </text>
                    </svg>
                    <div class="vp-donut-list">
                        @foreach ($browsers as $i => $b)
                            <div class="vp-donut-row">
                                <div class="vp-tip" style="bottom: calc(100% + 6px);">{{ $b->browser_name }}: {{ number_format($b->visitors) }} visitors ({{ round($b->visitors / $browserTotal * 100) }}%)</div>
                                <span class="vp-donut-name"><span class="vp-dot" style="background:{{ $bColors[$i % count($bColors)] }};"></span>{{ $b->browser_name }}</span>
                                <span class="vp-donut-val">{{ round($b->visitors / $browserTotal * 100) }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Most Visited Pages + Traffic Sources --}}
        <x-filament::section heading="Most visited pages &amp; traffic sources" description="Top pages by total views and where visitors came from">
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
                    <p class="pa-list-title">Traffic sources (Came from)</p>
                    @forelse ($sources as $source)
                        <div class="pa-list-row">
                            <span class="pa-list-name" title="{{ $source->source_name }}">{{ $source->source_name }}</span>
                            <span class="pa-list-value">{{ number_format($source->visitors) }}</span>
                        </div>
                    @empty
                        <p class="pa-empty">No sources yet.</p>
                    @endforelse
                </div>
            </div>
        </x-filament::section>

        {{-- Recent Visitor Journeys --}}
        <x-filament::section heading="Recent visitor journeys" description="Step-by-step paths of your latest 10 visitors (see where they start and stop)">
            <div class="vp-journeys">
                @forelse ($journeys as $j)
                    <div class="vp-jcard">
                        <div style="min-width:0;">
                            <div class="vp-jmeta">
                                <span class="vp-badge {{ $j['signed_in'] ? 'is-user' : '' }}">{{ $j['who'] }}</span>
                                <span>{{ $j['device'] }} · {{ $j['browser'] }} · via {{ $j['source'] }} · {{ $j['pages_count'] }} {{ $j['pages_count'] === 1 ? 'page' : 'pages' }}</span>
                            </div>
                            <div class="vp-jpath">
                                @foreach ($j['paths'] as $idx => $p)
                                    @if ($idx > 0)
                                        <span class="vp-arrow">→</span>
                                    @endif
                                    <span class="vp-step">{{ $p }}</span>
                                @endforeach
                                @if ($j['extra_steps'] > 0)
                                    <span class="vp-note">+{{ $j['extra_steps'] }} more</span>
                                @endif
                            </div>
                        </div>
                        <div class="vp-jright">
                            <div class="vp-drop">Stopped at {{ $j['dropped_at'] }}</div>
                            <div class="vp-time">{{ $j['last_seen'] }}</div>
                        </div>
                    </div>
                @empty
                    <p class="pa-empty">No visitor journeys recorded in this range yet.</p>
                @endforelse
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
