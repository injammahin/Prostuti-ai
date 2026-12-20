@php
    $t = $totals;
    $change = $t['previous'] ? round(($t['visitors'] - $t['previous']) / $t['previous'] * 100) : null;
    $maxDay = max(array_column($daily, 'visitors') ?: [1]) ?: 1;
    $gscOk = is_array($gsc) && ! isset($gsc['error']);
    $bars = function ($items) {
        $max = max($items->all() ?: [1]) ?: 1;
        return $items->map(fn ($value, $key) => ['key' => $key, 'value' => $value, 'width' => round($value / $max * 100)]);
    };
    $colors = ['#2563eb', '#0891b2', '#7c3aed', '#db2777', '#ea580c', '#16a34a', '#ca8a04', '#475569'];
@endphp

<x-filament-panels::page>
    <style>
        .sa { display: flex; flex-direction: column; gap: 1.5rem; }
        .sa-hero { position: relative; overflow: hidden; border-radius: 1.5rem; padding: 1.75rem 2rem; color: #fff;
            background: radial-gradient(900px 300px at 0% 0%, rgba(56,189,248,.45), transparent 60%), radial-gradient(800px 300px at 100% 100%, rgba(167,139,250,.45), transparent 60%), linear-gradient(135deg, #0b1e3f, #1e3a8a 60%, #0e7490);
            box-shadow: 0 20px 50px -22px rgba(30,58,138,.7); }
        .sa-hero::after { content: '✈'; position: absolute; right: 2rem; top: .5rem; font-size: 6rem; opacity: .08; transform: rotate(-20deg); }
        .sa-hero h2 { font-size: 1.6rem; font-weight: 800; letter-spacing: -.02em; }
        .sa-hero p { color: #cbd5e1; font-size: .9rem; margin-top: .3rem; max-width: 42rem; }
        .sa-live { display: inline-flex; align-items: center; gap: .5rem; margin-top: 1rem; padding: .4rem .8rem; border-radius: 999px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); font-size: .8rem; font-weight: 600; }
        .sa-pulse { width: .6rem; height: .6rem; border-radius: 99px; background: #22c55e; animation: sa-p 1.8s infinite; }
        @keyframes sa-p { 0% { box-shadow: 0 0 0 0 rgba(34,197,94,.7); } 70% { box-shadow: 0 0 0 10px rgba(34,197,94,0); } 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); } }
        .sa-stats { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(2, 1fr); gap: .85rem; margin-top: 1.4rem; }
        @media (min-width: 1024px) { .sa-stats { grid-template-columns: repeat(5, 1fr); } }
        .sa-stat { padding: .9rem 1rem; border-radius: 1rem; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.14); transition: transform .2s; }
        .sa-stat:hover { transform: translateY(-2px); }
        .sa-stat b { display: block; font-size: 1.65rem; font-weight: 800; }
        .sa-stat span { font-size: .7rem; color: #cbd5e1; text-transform: uppercase; letter-spacing: .06em; }
        .sa-stat em { font-style: normal; font-size: .7rem; font-weight: 700; margin-left: .3rem; padding: .05rem .4rem; border-radius: 99px; background: rgba(255,255,255,.18); }

        .sa-range { display: inline-flex; gap: .25rem; padding: .25rem; border-radius: 999px; background: rgba(148,163,184,.14); }
        .sa-range button { padding: .35rem .9rem; border-radius: 999px; font-size: .8rem; font-weight: 600; color: #64748b; }
        .sa-range button.on { background: #fff; color: #1d4ed8; box-shadow: 0 2px 8px rgba(15,23,42,.12); }
        .dark .sa-range button.on { background: #1e293b; color: #93c5fd; }

        .sa-grid { display: grid; gap: 1.25rem; grid-template-columns: 1fr; }
        @media (min-width: 1024px) { .sa-grid.two { grid-template-columns: 1fr 1fr; } .sa-grid.three { grid-template-columns: repeat(3, 1fr); } .sa-grid.wide { grid-template-columns: 3fr 2fr; } }
        .sa-card { border-radius: 1.25rem; padding: 1.3rem; background: #fff; border: 1px solid rgba(148,163,184,.22); box-shadow: 0 10px 30px -20px rgba(15,23,42,.25); transition: box-shadow .25s; }
        .sa-card:hover { box-shadow: 0 22px 45px -22px rgba(15,23,42,.3); }
        .dark .sa-card { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.08); }
        .sa-card h3 { font-size: 1rem; font-weight: 700; color: #0f172a; display: flex; gap: .45rem; align-items: center; }
        .dark .sa-card h3 { color: #f1f5f9; }
        .sa-card .sub { font-size: .76rem; color: #64748b; margin: .2rem 0 1rem; }

        .sa-chart { display: flex; align-items: flex-end; gap: 3px; height: 170px; padding-top: 1.2rem; border-bottom: 1px solid rgba(148,163,184,.35); }
        .sa-col { position: relative; flex: 1; height: 100%; display: flex; align-items: flex-end; }
        .sa-col i { display: block; width: 100%; min-height: 2px; border-radius: 5px 5px 0 0; background: linear-gradient(180deg, #38bdf8, #2563eb); transition: filter .15s; }
        .sa-col:hover i { filter: brightness(1.15) saturate(1.2); }
        .sa-col .tip { position: absolute; bottom: calc(100% + 6px); left: 50%; transform: translateX(-50%); white-space: nowrap; padding: .35rem .55rem; border-radius: .5rem; background: #0f172a; color: #fff; font-size: .7rem; font-weight: 600; opacity: 0; pointer-events: none; transition: opacity .15s; z-index: 5; }
        .sa-col:hover .tip { opacity: 1; }
        .sa-axis { display: flex; justify-content: space-between; font-size: .68rem; color: #94a3b8; margin-top: .35rem; }

        .sa-funnel { display: flex; flex-direction: column; gap: .9rem; }
        .sa-step-top { display: flex; justify-content: space-between; font-size: .85rem; font-weight: 600; color: #1e293b; }
        .dark .sa-step-top { color: #e2e8f0; }
        .sa-step-top b { font-variant-numeric: tabular-nums; } .sa-step-top small { color: #94a3b8; font-weight: 500; margin-left: .3rem; }
        .sa-track { height: .6rem; border-radius: 99px; background: rgba(148,163,184,.18); margin-top: .35rem; overflow: hidden; }
        .sa-fill { height: 100%; border-radius: 99px; transition: width .6s; }
        .sa-hint { font-size: .72rem; color: #94a3b8; margin-top: .25rem; }

        .sa-rows { display: flex; flex-direction: column; gap: .55rem; }
        .sa-row { display: grid; grid-template-columns: 1fr auto; gap: .2rem .75rem; font-size: .82rem; padding: .15rem .3rem; margin: 0 -.3rem; border-radius: .45rem; }
        .sa-row:hover { background: rgba(37,99,235,.06); }
        .sa-row .n { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #334155; font-weight: 600; } .dark .sa-row .n { color: #e2e8f0; }
        .sa-row .v { font-weight: 700; font-variant-numeric: tabular-nums; }
        .sa-row .bar { grid-column: 1 / -1; height: .35rem; border-radius: 99px; background: rgba(148,163,184,.16); overflow: hidden; }
        .sa-row .bar i { display: block; height: 100%; border-radius: 99px; }
        .sa-empty { font-size: .8rem; color: #94a3b8; text-align: center; padding: 1.25rem 0; }

        .sa-tips { display: grid; gap: .85rem; grid-template-columns: 1fr; }
        @media (min-width: 1024px) { .sa-tips { grid-template-columns: repeat(2, 1fr); } }
        .sa-tip { display: flex; gap: .8rem; padding: 1rem; border-radius: 1rem; background: linear-gradient(135deg, rgba(251,191,36,.12), rgba(249,115,22,.06)); border: 1px solid rgba(245,158,11,.28); }
        .sa-tip i { font-style: normal; font-size: 1.5rem; } .sa-tip b { display: block; font-size: .9rem; color: #7c2d12; } .dark .sa-tip b { color: #fdba74; }
        .sa-tip p { font-size: .8rem; color: #78350f; margin-top: .2rem; } .dark .sa-tip p { color: #fde68a; }

        .sa-j { padding: .8rem 1rem; border-radius: .9rem; border: 1px solid rgba(148,163,184,.22); background: rgba(148,163,184,.04); }
        .sa-j + .sa-j { margin-top: .6rem; }
        .sa-j-meta { display: flex; flex-wrap: wrap; gap: .4rem; align-items: center; font-size: .72rem; color: #64748b; }
        .sa-badge { padding: .1rem .5rem; border-radius: 999px; font-weight: 700; font-size: .68rem; background: rgba(100,116,139,.14); color: #334155; }
        .sa-badge.ok { background: rgba(16,185,129,.16); color: #047857; } .sa-badge.go { background: rgba(37,99,235,.14); color: #1d4ed8; }
        .sa-path { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .45rem; align-items: center; }
        .sa-path span { font-family: ui-monospace, monospace; font-size: .7rem; padding: .15rem .45rem; border-radius: .35rem; background: rgba(37,99,235,.08); color: #1e40af; border: 1px solid rgba(37,99,235,.16); }
        .dark .sa-path span { color: #93c5fd; }
        .sa-table { width: 100%; font-size: .8rem; border-collapse: collapse; }
        .sa-table th { text-align: left; font-size: .68rem; text-transform: uppercase; color: #94a3b8; padding: 0 .4rem .45rem; }
        .sa-table td { padding: .5rem .4rem; border-top: 1px solid rgba(148,163,184,.15); }
        .sa-table .num { text-align: right; font-variant-numeric: tabular-nums; }
        .sa-table tr:hover td { background: rgba(37,99,235,.04); }
    </style>

    <div class="sa">
        <section class="sa-hero">
            <h2>bd3schools Abroad — visitor overview</h2>
            <p>Everything that happens on /study-abroad: who comes, from where, what they read, where they leave and how many go on to log in or sign up.</p>
            <span class="sa-live" wire:poll.60s><span class="sa-pulse"></span>{{ $t['live'] }} on the study-abroad site now</span>
            <div class="sa-stats">
                <div class="sa-stat"><b>{{ number_format($t['visitors']) }}@if ($change !== null)<em>{{ $change >= 0 ? '▲' : '▼' }} {{ abs($change) }}%</em>@endif</b><span>Visitors</span></div>
                <div class="sa-stat"><b>{{ number_format($t['views']) }}</b><span>Page views</span></div>
                <div class="sa-stat"><b>{{ $t['perVisitor'] }}</b><span>Pages per visitor</span></div>
                <div class="sa-stat"><b>{{ $t['bounce'] }}%</b><span>Left after one page</span></div>
                <div class="sa-stat"><b>{{ number_format($funnel[2][1]) }}</b><span>Went to log in / sign up</span></div>
            </div>
        </section>

        <div class="sa-range">
            @foreach ([7 => '7 days', 28 => '28 days', 90 => '90 days'] as $value => $label)
                <button type="button" wire:click="setRange({{ $value }})" @class(['on' => $days === $value])>{{ $label }}</button>
            @endforeach
        </div>

        <section class="sa-card">
            <h3>💡 What to do next</h3>
            <p class="sub">Advice from the numbers on this page, most important first.</p>
            <div class="sa-tips">
                @foreach ($tips as [$icon, $title, $text])
                    <div class="sa-tip"><i>{{ $icon }}</i><div><b>{{ $title }}</b><p>{{ $text }}</p></div></div>
                @endforeach
            </div>
        </section>

        <div class="sa-grid wide">
            <section class="sa-card">
                <h3>📈 Visitors per day</h3>
                <p class="sub">Hover a bar to see the day.</p>
                <div class="sa-chart">
                    @foreach ($daily as $date => $day)
                        <div class="sa-col">
                            <i style="height: {{ max(1, round($day['visitors'] / $maxDay * 100)) }}%"></i>
                            <span class="tip">{{ \Illuminate\Support\Carbon::parse($date)->format('D, M j') }} · {{ $day['visitors'] }} visitors · {{ $day['views'] }} views</span>
                        </div>
                    @endforeach
                </div>
                <div class="sa-axis"><span>{{ \Illuminate\Support\Carbon::parse(array_key_first($daily))->format('M j') }}</span><span>{{ \Illuminate\Support\Carbon::parse(array_key_last($daily))->format('M j') }}</span></div>
            </section>
            <section class="sa-card">
                <h3>🎯 From visitor to user</h3>
                <p class="sub">How far study-abroad visitors go.</p>
                <div class="sa-funnel">
                    @foreach ($funnel as $i => [$label, $value, $hint])
                        @php $share = $t['visitors'] ? round($value / $t['visitors'] * 100, 1) : 0; @endphp
                        <div>
                            <div class="sa-step-top"><span>{{ $label }}</span><span><b>{{ number_format($value) }}</b><small>{{ $share }}%</small></span></div>
                            <div class="sa-track"><div class="sa-fill" style="width: {{ $i === 0 ? 100 : max(1, $share) }}%; background: {{ ['#1e3a8a', '#2563eb', '#0891b2', '#10b981'][$i] }}"></div></div>
                            <p class="sa-hint">{{ $hint }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="sa-card">
            <h3>🔎 How Google shows study abroad</h3>
            @if ($gscOk)
                <p class="sub">Search Console, only pages under /study-abroad (data is about 2 days behind).</p>
                <div class="sa-stats" style="margin-top:0">
                    @foreach ([['Impressions', number_format($gsc['totals']['impressions'])], ['Clicks', number_format($gsc['totals']['clicks'])], ['CTR', $gsc['totals']['ctr'].'%'], ['Avg. position', $gsc['totals']['position'] ?: '—']] as $i => [$label, $value])
                        <div class="sa-stat" style="background: {{ ['linear-gradient(135deg,#4f46e5,#7c3aed)', 'linear-gradient(135deg,#0891b2,#2563eb)', 'linear-gradient(135deg,#059669,#0d9488)', 'linear-gradient(135deg,#ea580c,#db2777)'][$i] }}; color:#fff"><b>{{ $value }}</b><span style="color:#e0e7ff">{{ $label }}</span></div>
                    @endforeach
                </div>
                <div class="sa-grid two" style="margin-top:1.1rem">
                    <div>
                        <table class="sa-table">
                            <thead><tr><th>Search query</th><th class="num">Impr.</th><th class="num">Clicks</th><th class="num">Pos.</th></tr></thead>
                            <tbody>
                                @forelse ($gsc['queries'] as $row)
                                    <tr><td>{{ $row['key'] }}</td><td class="num">{{ number_format($row['impressions']) }}</td><td class="num">{{ $row['clicks'] }}</td><td class="num">{{ $row['position'] }}</td></tr>
                                @empty
                                    <tr><td colspan="4" class="sa-empty">No search queries yet — Google is not showing these pages.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div>
                        <table class="sa-table">
                            <thead><tr><th>Page</th><th class="num">Impr.</th><th class="num">Clicks</th></tr></thead>
                            <tbody>
                                @forelse ($gsc['pages'] as $row)
                                    <tr><td><a href="{{ $row['key'] }}" target="_blank" class="hover:underline">{{ preg_replace('#^https?://[^/]+/study-abroad#', '', $row['key']) ?: '/' }}</a></td><td class="num">{{ number_format($row['impressions']) }}</td><td class="num">{{ $row['clicks'] }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="sa-empty">No pages in Google results yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @elseif (is_array($gsc))
                <p class="sub" style="color:#b91c1c">⚠️ {{ $gsc['error'] }}</p>
            @else
                <p class="sub">Connect Google in <a href="{{ \App\Filament\Pages\MediaKit::getUrl() }}" class="font-semibold text-primary-600 underline">Media kit</a> to see impressions, clicks and search queries for these pages.</p>
            @endif
        </section>

        <div class="sa-grid three">
            @foreach ([['🧭 Sections people use', $sections], ['🌍 Countries people look at', $countries], ['🗣️ Language', $languages]] as [$heading, $items])
                <section class="sa-card">
                    <h3>{{ $heading }}</h3>
                    <p class="sub">Unique visitors.</p>
                    <div class="sa-rows">
                        @forelse ($bars($items) as $i => $row)
                            <div class="sa-row"><span class="n">{{ $row['key'] }}</span><span class="v">{{ $row['value'] }}</span><span class="bar"><i style="width: {{ $row['width'] }}%; background: {{ $colors[$loop->index % 8] }}"></i></span></div>
                        @empty
                            <p class="sa-empty">No visits yet.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>

        <div class="sa-grid three">
            @foreach ([['🛬 Where they land', $entries, 'First study-abroad page of each visitor'], ['🚪 Where they leave', $exits, 'Last page: add "next step" links here'], ['🔗 Where they come from', $sources, 'Website that sent them']] as [$heading, $items, $sub])
                <section class="sa-card">
                    <h3>{{ $heading }}</h3>
                    <p class="sub">{{ $sub }}</p>
                    <div class="sa-rows">
                        @forelse ($bars($items) as $row)
                            <div class="sa-row"><span class="n">{{ preg_replace('#^/study-abroad#', '', $row['key']) ?: '/' }}</span><span class="v">{{ $row['value'] }}</span><span class="bar"><i style="width: {{ $row['width'] }}%; background: {{ $colors[($loop->index + 2) % 8] }}"></i></span></div>
                        @empty
                            <p class="sa-empty">No visits yet.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>

        <div class="sa-grid wide">
            <section class="sa-card">
                <h3>📄 Most viewed pages</h3>
                <p class="sub">Views and unique visitors.</p>
                <table class="sa-table">
                    <thead><tr><th>Page</th><th class="num">Views</th><th class="num">Visitors</th></tr></thead>
                    <tbody>
                        @forelse ($pages as $row)
                            <tr><td><a href="{{ $row['path'] }}" target="_blank" class="hover:underline">{{ $row['path'] }}</a></td><td class="num">{{ $row['views'] }}</td><td class="num">{{ $row['visitors'] }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="sa-empty">No visits yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
            <section class="sa-card">
                <h3>📱 Devices</h3>
                <p class="sub">Unique visitors.</p>
                <div class="sa-rows">
                    @forelse ($bars($devices) as $row)
                        <div class="sa-row"><span class="n">{{ ucfirst($row['key']) }}</span><span class="v">{{ $row['value'] }}</span><span class="bar"><i style="width: {{ $row['width'] }}%; background: {{ $colors[$loop->index] }}"></i></span></div>
                    @empty
                        <p class="sa-empty">No visits yet.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="sa-card">
            <h3>🧳 Recent visitor journeys</h3>
            <p class="sub">The pages each of the latest visitors opened on study abroad, in order.</p>
            @forelse ($journeys as $journey)
                <div class="sa-j">
                    <div class="sa-j-meta">
                        <span>{{ $journey['when'] }}</span><span class="sa-badge">{{ $journey['device'] ?: 'unknown' }}</span>
                        @if ($journey['auth'])<span class="sa-badge go">went to log in / sign up</span>@endif
                        @if ($journey['user'])<span class="sa-badge ok">signed in</span>@endif
                    </div>
                    <div class="sa-path">
                        @foreach ($journey['steps'] as $step)<span>{{ $step }}</span>@if (! $loop->last)<b style="color:#94a3b8">→</b>@endif @endforeach
                    </div>
                </div>
            @empty
                <p class="sa-empty">No visitors in this period.</p>
            @endforelse
        </section>
    </div>
</x-filament-panels::page>
