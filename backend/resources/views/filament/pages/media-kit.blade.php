@php
    $compact = function ($n): string {
        $n = (float) $n;
        return match (true) {
            $n >= 1_000_000 => round($n / 1_000_000, 1).'M',
            $n >= 1_000 => round($n / 1_000, 1).'K',
            default => number_format($n),
        };
    };
    $delta = function ($now, $before, bool $lowerIsBetter = false): ?array {
        if (! $before) {
            return null;
        }
        $change = round(($now - $before) / $before * 100, 1);
        $good = $lowerIsBetter ? $change <= 0 : $change >= 0;
        return ['text' => ($change >= 0 ? '▲ ' : '▼ ').abs($change).'%', 'good' => $good];
    };
    $path = function (array $values, int $w = 600, int $h = 160, bool $area = false): string {
        $count = count($values);
        if ($count < 2) {
            return '';
        }
        $max = max($values) ?: 1;
        $points = [];
        foreach (array_values($values) as $i => $v) {
            $points[] = round($i / ($count - 1) * $w, 1).','.round($h - ($v / $max) * ($h - 12) - 4, 1);
        }
        $line = 'M'.implode(' L', $points);
        return $area ? $line." L{$w},{$h} L0,{$h} Z" : $line;
    };
    $gscOk = is_array($gsc) && ! isset($gsc['error']);
    $gaOk = is_array($ga) && ! isset($ga['error']);
    $deviceColors = ['mobile' => '#6366f1', 'desktop' => '#06b6d4', 'tablet' => '#f59e0b'];
@endphp

<x-filament-panels::page>
    <style>
        .mk { display: flex; flex-direction: column; gap: 1.5rem; }
        .mk-hero { position: relative; overflow: hidden; border-radius: 1.5rem; padding: 2rem; color: #fff;
            background: radial-gradient(1200px 400px at 0% 0%, rgba(99,102,241,.55), transparent 60%),
                        radial-gradient(900px 400px at 100% 100%, rgba(6,182,212,.45), transparent 60%),
                        linear-gradient(135deg, #0f172a 0%, #1e1b4b 55%, #0c4a6e 100%);
            box-shadow: 0 20px 50px -20px rgba(30,27,75,.6); }
        .mk-hero::after { content: ''; position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,.08) 1px, transparent 1px); background-size: 22px 22px; pointer-events: none; }
        .mk-hero-top { position: relative; z-index: 1; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; align-items: flex-start; }
        .mk-brand { font-size: 2rem; font-weight: 800; letter-spacing: -.02em; line-height: 1.1; }
        .mk-brand span { background: linear-gradient(90deg, #a5b4fc, #67e8f9); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .mk-tag { margin-top: .4rem; color: #cbd5e1; font-size: .95rem; max-width: 40rem; }
        .mk-chips { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
        .mk-chip { padding: .3rem .75rem; border-radius: 999px; font-size: .75rem; font-weight: 600; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); backdrop-filter: blur(6px); }
        .mk-live { display: flex; align-items: center; gap: .6rem; padding: .7rem 1rem; border-radius: 1rem; background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.16); backdrop-filter: blur(8px); }
        .mk-pulse { width: .7rem; height: .7rem; border-radius: 99px; background: #22c55e; box-shadow: 0 0 0 0 rgba(34,197,94,.7); animation: mk-pulse 1.8s infinite; }
        @keyframes mk-pulse { 70% { box-shadow: 0 0 0 12px rgba(34,197,94,0); } 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); } }
        .mk-live b { font-size: 1.6rem; line-height: 1; }
        .mk-live small { display: block; font-size: .7rem; color: #cbd5e1; }
        .mk-hero-stats { position: relative; z-index: 1; display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-top: 1.75rem; }
        @media (min-width: 900px) { .mk-hero-stats { grid-template-columns: repeat(4, 1fr); } }
        .mk-hs { padding: 1rem 1.1rem; border-radius: 1rem; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.12); }
        .mk-hs b { display: block; font-size: 1.75rem; font-weight: 800; letter-spacing: -.02em; }
        .mk-hs span { font-size: .75rem; color: #cbd5e1; text-transform: uppercase; letter-spacing: .06em; }

        .mk-range { display: inline-flex; gap: .25rem; padding: .25rem; border-radius: 999px; background: rgba(148,163,184,.12); }
        .mk-range button { padding: .35rem .9rem; border-radius: 999px; font-size: .8rem; font-weight: 600; color: #64748b; }
        .mk-range button.is-on { background: #fff; color: #4f46e5; box-shadow: 0 2px 8px rgba(15,23,42,.12); }
        .dark .mk-range button.is-on { background: #1e293b; color: #a5b4fc; }
        .mk-bar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; }
        .mk-note { font-size: .75rem; color: #94a3b8; }

        .mk-grid { display: grid; gap: 1.25rem; grid-template-columns: 1fr; }
        @media (min-width: 1024px) { .mk-grid.two { grid-template-columns: 1fr 1fr; } .mk-grid.three { grid-template-columns: repeat(3, 1fr); } .mk-grid.wide { grid-template-columns: 2fr 1fr; } }
        .mk-card { position: relative; border-radius: 1.25rem; padding: 1.35rem; background: #fff; border: 1px solid rgba(148,163,184,.22); box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 10px 30px -18px rgba(15,23,42,.18); }
        .dark .mk-card { background: rgba(255,255,255,.03); border-color: rgba(255,255,255,.08); }
        .mk-h { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: 1rem; }
        .mk-h h3 { font-size: 1rem; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: .5rem; }
        .dark .mk-h h3 { color: #f1f5f9; }
        .mk-src { font-size: .68rem; font-weight: 700; padding: .2rem .55rem; border-radius: 999px; text-transform: uppercase; letter-spacing: .05em; }
        .mk-src.gsc { background: rgba(66,133,244,.12); color: #1a73e8; }
        .mk-src.ga { background: rgba(249,171,0,.15); color: #b06000; }
        .mk-src.own { background: rgba(16,185,129,.14); color: #047857; }

        .mk-kpis { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        @media (min-width: 1024px) { .mk-kpis { grid-template-columns: repeat(4, 1fr); } }
        .mk-kpi { border-radius: 1.1rem; padding: 1.1rem; color: #fff; position: relative; overflow: hidden; }
        .mk-kpi::after { content: ''; position: absolute; right: -30px; top: -30px; width: 110px; height: 110px; border-radius: 99px; background: rgba(255,255,255,.12); }
        .mk-kpi span { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; opacity: .85; }
        .mk-kpi b { display: block; font-size: 1.8rem; font-weight: 800; margin-top: .2rem; letter-spacing: -.02em; }
        .mk-kpi em { font-style: normal; font-size: .72rem; font-weight: 700; padding: .12rem .45rem; border-radius: 999px; background: rgba(255,255,255,.2); }
        .k1 { background: linear-gradient(135deg, #4f46e5, #7c3aed); } .k2 { background: linear-gradient(135deg, #0891b2, #2563eb); }
        .k3 { background: linear-gradient(135deg, #059669, #0d9488); } .k4 { background: linear-gradient(135deg, #ea580c, #db2777); }

        .mk-chart svg { width: 100%; height: 180px; display: block; }
        .mk-legend { display: flex; gap: 1rem; font-size: .75rem; color: #64748b; margin-top: .5rem; }
        .mk-dot { display: inline-block; width: .6rem; height: .6rem; border-radius: 99px; margin-right: .35rem; vertical-align: middle; }
        .mk-axis { display: flex; justify-content: space-between; font-size: .68rem; color: #94a3b8; margin-top: .25rem; }

        .mk-rows { display: flex; flex-direction: column; gap: .55rem; }
        .mk-row { display: grid; grid-template-columns: 1fr auto; gap: .2rem .75rem; font-size: .82rem; }
        .mk-row .n { color: #334155; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dark .mk-row .n { color: #e2e8f0; }
        .mk-row .v { font-weight: 700; font-variant-numeric: tabular-nums; color: #0f172a; }
        .dark .mk-row .v { color: #f8fafc; }
        .mk-track { grid-column: 1 / -1; height: .4rem; border-radius: 99px; background: rgba(148,163,184,.18); overflow: hidden; }
        .mk-fill { height: 100%; border-radius: 99px; background: linear-gradient(90deg, #6366f1, #06b6d4); }

        .mk-table { width: 100%; font-size: .8rem; border-collapse: collapse; }
        .mk-table th { text-align: left; font-size: .68rem; text-transform: uppercase; letter-spacing: .05em; color: #94a3b8; padding: 0 .5rem .5rem; }
        .mk-table td { padding: .55rem .5rem; border-top: 1px solid rgba(148,163,184,.15); color: #334155; }
        .dark .mk-table td { color: #e2e8f0; }
        .mk-table td.num, .mk-table th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .mk-table td.q { max-width: 22rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; }
        .mk-pos { display: inline-block; min-width: 2.2rem; text-align: center; padding: .1rem .4rem; border-radius: .4rem; font-weight: 700; font-size: .72rem; }
        .mk-pos.top { background: rgba(16,185,129,.15); color: #047857; } .mk-pos.mid { background: rgba(245,158,11,.15); color: #b45309; } .mk-pos.low { background: rgba(148,163,184,.18); color: #475569; }

        .mk-inv { display: grid; grid-template-columns: repeat(2, 1fr); gap: .85rem; }
        @media (min-width: 1024px) { .mk-inv { grid-template-columns: repeat(4, 1fr); } }
        .mk-inv div { padding: 1rem; border-radius: 1rem; background: linear-gradient(180deg, rgba(99,102,241,.06), rgba(6,182,212,.04)); border: 1px solid rgba(99,102,241,.14); }
        .mk-inv i { font-style: normal; font-size: 1.4rem; }
        .mk-inv b { display: block; font-size: 1.4rem; font-weight: 800; color: #1e1b4b; margin-top: .25rem; }
        .dark .mk-inv b { color: #e0e7ff; }
        .mk-inv span { font-size: .75rem; color: #64748b; }

        .mk-ads { display: grid; grid-template-columns: 1fr; gap: 1rem; }
        @media (min-width: 768px) { .mk-ads { grid-template-columns: repeat(3, 1fr); } }
        .mk-ad { padding: 1.1rem; border-radius: 1rem; border: 1px dashed rgba(99,102,241,.35); background: rgba(99,102,241,.03); }
        .mk-ad h4 { font-weight: 700; font-size: .9rem; color: #1e1b4b; } .dark .mk-ad h4 { color: #e0e7ff; }
        .mk-ad p { font-size: .78rem; color: #64748b; margin-top: .3rem; }
        .mk-ad small { display: inline-block; margin-top: .6rem; font-size: .7rem; font-weight: 700; color: #4f46e5; background: rgba(99,102,241,.1); padding: .15rem .5rem; border-radius: 999px; }

        .mk-setup { border-radius: 1.25rem; padding: 1.5rem; background: linear-gradient(135deg, rgba(251,191,36,.12), rgba(249,115,22,.08)); border: 1px solid rgba(245,158,11,.3); }
        .mk-setup h3 { font-weight: 800; color: #92400e; } .dark .mk-setup h3 { color: #fcd34d; }
        .mk-setup ol { margin-top: .75rem; padding-left: 1.2rem; list-style: decimal; font-size: .85rem; color: #78350f; display: flex; flex-direction: column; gap: .45rem; }
        .dark .mk-setup ol { color: #fde68a; }
        .mk-setup code { font-size: .75rem; padding: .1rem .35rem; border-radius: .3rem; background: rgba(0,0,0,.07); }
        .mk-err { font-size: .8rem; color: #b91c1c; background: rgba(239,68,68,.08); border: 1px solid rgba(239,68,68,.25); padding: .75rem 1rem; border-radius: .75rem; }
        .mk-empty { font-size: .8rem; color: #94a3b8; padding: 1rem 0; text-align: center; }

        .mk-cta { border-radius: 1.5rem; padding: 1.75rem; text-align: center; color: #fff; background: linear-gradient(135deg, #4f46e5, #0891b2); }
        .mk-cta h3 { font-size: 1.35rem; font-weight: 800; } .mk-cta p { color: #e0e7ff; font-size: .9rem; margin-top: .35rem; }


        /* Google-style interactive chart */
        .mk-tiles { display: grid; gap: 0; border-radius: 1rem; overflow: hidden; border: 1px solid rgba(148,163,184,.25); }
        @media (max-width: 900px) { .mk-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; } }
        .mk-tile { position: relative; text-align: left; padding: 1rem 1.1rem 1.05rem; background: #fff; border-right: 1px solid rgba(148,163,184,.2); transition: background .25s, color .25s, transform .2s; color: #334155; cursor: pointer; }
        .dark .mk-tile { background: rgba(255,255,255,.02); color: #cbd5e1; }
        .mk-tile:last-child { border-right: 0; }
        .mk-tile:not(.is-on):not(.is-static):hover { background: color-mix(in srgb, var(--c) 7%, transparent); }
        .mk-tile.is-on { color: #fff; box-shadow: inset 0 -3px 0 rgba(0,0,0,.12); }
        .mk-tile.is-static { cursor: default; background: linear-gradient(180deg, rgba(148,163,184,.06), transparent); }
        .mk-tile-top { display: flex; align-items: center; gap: .45rem; font-size: .78rem; font-weight: 600; }
        .mk-check { display: inline-flex; width: 1rem; height: 1rem; border-radius: .25rem; border: 2px solid var(--c, #fff); align-items: center; justify-content: center; }
        .mk-check svg { width: .75rem; height: .75rem; opacity: 0; }
        .mk-tile.is-on .mk-check { border-color: #fff; background: rgba(255,255,255,.25); }
        .mk-tile.is-on .mk-check svg { opacity: 1; }
        .mk-tile b { display: block; font-size: 1.9rem; font-weight: 800; letter-spacing: -.03em; margin-top: .35rem; line-height: 1.1; }
        .mk-delta { display: flex; align-items: baseline; gap: .35rem; margin-top: .35rem; font-size: .74rem; font-weight: 700; }
        .mk-delta.up { color: #059669; } .mk-delta.down { color: #dc2626; }
        .mk-tile.is-on .mk-delta { color: #fff; }
        .mk-delta small { font-weight: 500; opacity: .7; font-size: .68rem; }
        .mk-plot-wrap { margin-top: 1.4rem; padding: 0 .25rem; }
        .mk-plot { position: relative; height: 280px; cursor: crosshair; }
        .mk-plot svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
        .mk-grid-lines { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: space-between; pointer-events: none; }
        .mk-grid-lines i { display: block; border-top: 1px dashed rgba(148,163,184,.28); }
        .mk-grid-lines i:last-child { border-top-style: solid; border-color: rgba(148,163,184,.45); }
        .mk-cross { position: absolute; top: 0; bottom: 0; width: 1px; background: linear-gradient(180deg, transparent, rgba(100,116,139,.55) 12%, rgba(100,116,139,.55)); pointer-events: none; }
        .mk-point { position: absolute; width: 12px; height: 12px; margin: -6px 0 0 -6px; border-radius: 99px; background: #fff; border: 3px solid var(--c); box-shadow: 0 0 0 4px color-mix(in srgb, var(--c) 22%, transparent), 0 2px 6px rgba(15,23,42,.25); pointer-events: none; }
        .mk-tip { position: absolute; top: 8px; transform: translateX(14px); min-width: 12rem; padding: .7rem .85rem; border-radius: .8rem; background: rgba(15,23,42,.94); color: #fff; box-shadow: 0 18px 40px -12px rgba(15,23,42,.55); backdrop-filter: blur(8px); pointer-events: none; z-index: 5; }
        .mk-tip.is-right { transform: translateX(calc(-100% - 14px)); }
        .mk-tip-date { font-size: .7rem; font-weight: 700; letter-spacing: .03em; color: #94a3b8; margin-bottom: .45rem; text-transform: uppercase; }
        .mk-tip-row { display: flex; justify-content: space-between; gap: 1rem; font-size: .8rem; padding: .15rem 0; }
        .mk-tip-row span { display: flex; align-items: center; gap: .45rem; color: #e2e8f0; }
        .mk-tip-row i { width: .6rem; height: .6rem; border-radius: 99px; }
        .mk-tip-row b { font-variant-numeric: tabular-nums; }
        .mk-xaxis { position: relative; height: 1.6rem; margin-top: .4rem; }
        .mk-xaxis span { position: absolute; transform: translateX(-50%); font-size: .7rem; color: #94a3b8; white-space: nowrap; }
        .mk-xaxis span:first-child { transform: none; }

        /* Hover polish */
        .mk-card { transition: box-shadow .25s, transform .25s; }
        .mk-card:hover { box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 22px 45px -22px rgba(15,23,42,.28); }
        .mk-row[data-tip] { position: relative; padding: .2rem .35rem; margin: 0 -.35rem; border-radius: .5rem; transition: background .15s; cursor: default; }
        .mk-row[data-tip]:hover { background: rgba(99,102,241,.06); }
        .mk-row[data-tip]:hover::after { content: attr(data-tip); position: absolute; left: 50%; bottom: calc(100% + 6px); transform: translateX(-50%); white-space: nowrap; padding: .35rem .6rem; border-radius: .5rem; background: #0f172a; color: #fff; font-size: .7rem; font-weight: 600; z-index: 10; box-shadow: 0 10px 25px -10px rgba(15,23,42,.6); }
        .mk-table tbody tr { transition: background .15s; }
        .mk-table tbody tr:hover { background: rgba(66,133,244,.05); }
        .mk-fill { transition: width .6s cubic-bezier(.2,.8,.2,1); }
        .mk-hs { transition: transform .2s, background .2s; } .mk-hs:hover { transform: translateY(-2px); background: rgba(255,255,255,.12); }
        .mk-ad { transition: transform .2s, border-color .2s, box-shadow .2s; } .mk-ad:hover { transform: translateY(-3px); border-style: solid; box-shadow: 0 14px 30px -18px rgba(79,70,229,.5); }
        .mk-inv div { transition: transform .2s; } .mk-inv div:hover { transform: translateY(-3px); }

        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, .mk-noprint { display: none !important; }
            .fi-main { padding: 0 !important; max-width: none !important; }
            .mk-card, .mk-kpi, .mk-hero, .mk-cta { break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            body { background: #fff !important; }
        }
    </style>

    <div class="mk">
        {{-- Hero --}}
        <section class="mk-hero">
            <div class="mk-hero-top">
                <div>
                    <div class="mk-brand">{{ $site['name'] }} <span>Media Kit</span></div>
                    <p class="mk-tag">Bangladesh's free preparation platform for BCS, bank, primary, NTRCA and government job exams, university admission and study abroad, used every day by job seekers and students.</p>
                    <div class="mk-chips">
                        <span class="mk-chip">🌐 {{ $site['url'] }}</span>
                        <span class="mk-chip">🇧🇩 Bangla + English</span>
                        <span class="mk-chip">📱 Mobile-first PWA</span>
                        <span class="mk-chip">📅 Last {{ $days }} days</span>
                    </div>
                </div>
                <div class="mk-live" wire:poll.60s>
                    <span class="mk-pulse"></span>
                    <div>
                        <b>{{ $realtime ?? '—' }}</b>
                        <small>people on the site now</small>
                    </div>
                </div>
            </div>
            <div class="mk-hero-stats">
                <div class="mk-hs"><b>{{ $gaOk ? $compact($ga['totals']['activeUsers']) : $compact($own['visitors']) }}</b><span>Visitors</span></div>
                <div class="mk-hs"><b>{{ $gaOk ? $compact($ga['totals']['screenPageViews']) : $compact($own['views']) }}</b><span>Page views</span></div>
                <div class="mk-hs"><b>{{ $gscOk ? $compact($gsc['totals']['impressions']) : '—' }}</b><span>Google impressions</span></div>
                <div class="mk-hs"><b>{{ $gscOk ? $compact($gsc['totals']['clicks']) : '—' }}</b><span>Google clicks</span></div>
            </div>
        </section>

        <div class="mk-bar mk-noprint">
            <div class="mk-range">
                @foreach ([7 => '7 days', 28 => '28 days', 90 => '90 days'] as $value => $label)
                    <button type="button" wire:click="setRange({{ $value }})" @class(['is-on' => $days === $value])>{{ $label }}</button>
                @endforeach
            </div>
            <span class="mk-note">Google numbers refresh every 30 minutes. Search Console data is about 2 days behind.</span>
        </div>

        {{-- Setup guide --}}
        @if (! $gscReady || ! $gaReady)
            <section class="mk-setup mk-noprint">
                <h3>⚙️ Connect Google Search Console and Analytics</h3>
                <ol>
                    <li>In <b>console.cloud.google.com</b> (APIs &amp; Services → Library), turn on the <b>Google Search Console API</b> and the <b>Google Analytics Data API</b>.</li>
                    <li>Credentials → OAuth client (Web application) with the redirect URI <code>{{ url('/admin/google/callback') }}</code>.</li>
                    <li>In <code>.env</code> set <code>GOOGLE_MEDIA_KIT_CLIENT_ID</code>, <code>GOOGLE_MEDIA_KIT_CLIENT_SECRET</code>, <code>GOOGLE_SEARCH_CONSOLE_SITE=sc-domain:bd3schools.com</code> and <code>GOOGLE_ANALYTICS_PROPERTY=</code> (the GA4 Property ID, numbers only). Then run <code>php artisan config:clear &amp;&amp; php artisan optimize</code>.</li>
                    <li>OAuth consent screen → <b>Audience</b>: add your Google account as a test user, or press <b>Publish app</b> (in Testing mode Google ends the connection after 7 days).</li>
                    <li>Press <b>Connect Google</b> above and sign in with the account that owns Search Console and Analytics.</li>
                </ol>
                <p class="mk-note" style="margin-top:.75rem">
                    Status: OAuth client {{ $oauthReady ? '✅' : '❌' }} · Google connected {{ $hasKey ? '✅' : '❌' }} · Search Console {{ $gscReady ? '✅' : '❌' }} · Analytics {{ $gaReady ? '✅' : '❌' }}
                </p>
            </section>
        @endif

        {{-- Search Console --}}
        @if (is_array($gsc) && isset($gsc['error']))
            <div class="mk-err">⚠️ {{ $gsc['error'] }}</div>
        @endif
        @if ($gscOk)
            <section class="mk-card">
                <div class="mk-h"><h3>🔎 Google Search performance</h3><span class="mk-src gsc">Search Console</span></div>
                @include('filament.pages.partials.media-kit-chart', ['chart' => $gscChart, 'id' => 'gsc'])
            </section>

            <div class="mk-grid wide">
                <section class="mk-card">
                    <div class="mk-h"><h3>🏆 Top search queries</h3><span class="mk-src gsc">Search Console</span></div>
                    <table class="mk-table">
                        <thead><tr><th>Query</th><th class="num">Clicks</th><th class="num">Impr.</th><th class="num">CTR</th><th class="num">Pos.</th></tr></thead>
                        <tbody>
                            @forelse ($gsc['queries'] as $row)
                                <tr>
                                    <td class="q" title="{{ $row['key'] }}">{{ $row['key'] }}</td>
                                    <td class="num">{{ number_format($row['clicks']) }}</td>
                                    <td class="num">{{ $compact($row['impressions']) }}</td>
                                    <td class="num">{{ $row['ctr'] }}%</td>
                                    <td class="num"><span @class(['mk-pos', 'top' => $row['position'] <= 3, 'mid' => $row['position'] > 3 && $row['position'] <= 10, 'low' => $row['position'] > 10])>{{ $row['position'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="mk-empty">No data yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>
                <section class="mk-card">
                    <div class="mk-h"><h3>📱 Search by device</h3><span class="mk-src gsc">GSC</span></div>
                    @php $devTotal = array_sum(array_column($gsc['devices'], 'clicks')) ?: 1; @endphp
                    <div class="mk-rows">
                        @foreach ($gsc['devices'] as $row)
                            <div class="mk-row" data-tip="{{ number_format($row['clicks']) }} clicks · {{ number_format($row['impressions']) }} impressions · CTR {{ $row['ctr'] }}%">
                                <span class="n">{{ ucfirst(strtolower($row['key'])) }}</span><span class="v">{{ round($row['clicks'] / $devTotal * 100) }}%</span>
                                <div class="mk-track"><div class="mk-fill" style="width: {{ round($row['clicks'] / $devTotal * 100) }}%; background: {{ $deviceColors[strtolower($row['key'])] ?? '#6366f1' }}"></div></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mk-h" style="margin-top:1.5rem"><h3>🌏 Search by country</h3></div>
                    @php $cTotal = max(array_column($gsc['countries'], 'clicks') ?: [1]) ?: 1; @endphp
                    <div class="mk-rows">
                        @foreach ($gsc['countries'] as $row)
                            <div class="mk-row" data-tip="{{ number_format($row['clicks']) }} clicks · {{ number_format($row['impressions']) }} impressions · position {{ $row['position'] }}">
                                <span class="n">{{ strtoupper($row['key']) }}</span><span class="v">{{ number_format($row['clicks']) }}</span>
                                <div class="mk-track"><div class="mk-fill" style="width: {{ round($row['clicks'] / $cTotal * 100) }}%"></div></div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>

            <section class="mk-card">
                <div class="mk-h"><h3>📄 Pages that win on Google</h3><span class="mk-src gsc">Search Console</span></div>
                <table class="mk-table">
                    <thead><tr><th>Page</th><th class="num">Clicks</th><th class="num">Impressions</th><th class="num">Position</th></tr></thead>
                    <tbody>
                        @foreach ($gsc['pages'] as $row)
                            <tr>
                                <td class="q"><a href="{{ $row['key'] }}" target="_blank" rel="noopener" class="hover:underline">{{ preg_replace('#^https?://[^/]+#', '', $row['key']) ?: '/' }}</a></td>
                                <td class="num">{{ number_format($row['clicks']) }}</td>
                                <td class="num">{{ $compact($row['impressions']) }}</td>
                                <td class="num">{{ $row['position'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        {{-- Google Analytics --}}
        @if (is_array($ga) && isset($ga['error']))
            <div class="mk-err">⚠️ {{ $ga['error'] }}</div>
        @endif
        @if ($gaOk)
            <section class="mk-card">
                <div class="mk-h"><h3>📈 Audience & engagement</h3><span class="mk-src ga">Analytics 4</span></div>
                @include('filament.pages.partials.media-kit-chart', ['chart' => $gaChart, 'id' => 'ga'])
            </section>

            <div class="mk-grid three">
                @foreach ([['🚦 Traffic sources', 'channels', 'sessions'], ['🌍 Top countries', 'countries', 'users'], ['🏙️ Top cities', 'cities', 'users']] as [$heading, $key, $unit])
                    @php $max = max(array_column($ga[$key], 'value') ?: [1]) ?: 1; @endphp
                    <section class="mk-card">
                        <div class="mk-h"><h3>{{ $heading }}</h3><span class="mk-src ga">GA4</span></div>
                        <div class="mk-rows">
                            @forelse ($ga[$key] as $row)
                                <div class="mk-row" data-tip="{{ number_format($row['value']) }} {{ $unit }}">
                                    <span class="n">{{ $row['key'] }}</span><span class="v">{{ $compact($row['value']) }}</span>
                                    <div class="mk-track"><div class="mk-fill" style="width: {{ round($row['value'] / $max * 100) }}%"></div></div>
                                </div>
                            @empty
                                <p class="mk-empty">No data yet.</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="mk-grid wide">
                <section class="mk-card">
                    <div class="mk-h"><h3>🔥 Most viewed pages</h3><span class="mk-src ga">GA4</span></div>
                    @php $max = max(array_column($ga['pages'], 'value') ?: [1]) ?: 1; @endphp
                    <div class="mk-rows">
                        @foreach ($ga['pages'] as $row)
                            <div class="mk-row" data-tip="{{ number_format($row['value']) }} page views">
                                <span class="n">{{ $row['key'] }}</span><span class="v">{{ $compact($row['value']) }}</span>
                                <div class="mk-track"><div class="mk-fill" style="width: {{ round($row['value'] / $max * 100) }}%"></div></div>
                            </div>
                        @endforeach
                    </div>
                </section>
                <section class="mk-card">
                    <div class="mk-h"><h3>💻 Devices</h3><span class="mk-src ga">GA4</span></div>
                    @php
                        $devTotal = array_sum(array_column($ga['devices'], 'value')) ?: 1;
                        $offset = 0;
                    @endphp
                    <svg viewBox="0 0 42 42" style="width:9rem;height:9rem;margin:0 auto;display:block">
                        <circle cx="21" cy="21" r="15.9" fill="none" stroke="rgba(148,163,184,.2)" stroke-width="5"/>
                        @foreach ($ga['devices'] as $row)
                            @php $share = $row['value'] / $devTotal * 100; @endphp
                            <circle cx="21" cy="21" r="15.9" fill="none" stroke="{{ $deviceColors[$row['key']] ?? '#94a3b8' }}" stroke-width="5"
                                stroke-dasharray="{{ round($share, 2) }} {{ round(100 - $share, 2) }}" stroke-dashoffset="{{ round(25 - $offset, 2) }}"/>
                            @php $offset += $share; @endphp
                        @endforeach
                    </svg>
                    <div class="mk-rows" style="margin-top:1rem">
                        @foreach ($ga['devices'] as $row)
                            <div class="mk-row"><span class="n"><i class="mk-dot" style="background: {{ $deviceColors[$row['key']] ?? '#94a3b8' }}"></i>{{ ucfirst($row['key']) }}</span><span class="v">{{ round($row['value'] / $devTotal * 100) }}%</span></div>
                        @endforeach
                    </div>
                </section>
            </div>
        @endif

        @if (! $gaOk)
            <section class="mk-card">
                <div class="mk-h"><h3>👥 Website visitors (own counter)</h3><span class="mk-src own">bd3schools</span></div>
                <div class="mk-kpis">
                    <div class="mk-kpi k1"><span>Visitors</span><b>{{ $compact($own['visitors']) }}</b></div>
                    <div class="mk-kpi k2"><span>Page views</span><b>{{ $compact($own['views']) }}</b></div>
                </div>
            </section>
        @endif

        {{-- What the website offers --}}
        <section class="mk-card">
            <div class="mk-h"><h3>🧰 What the website offers</h3><span class="mk-src own">Live from database</span></div>
            <div class="mk-inv">
                @foreach ($inventory as $item)
                    <div><i>{{ $item['icon'] }}</i><b>{{ number_format($item['value']) }}</b><span>{{ $item['label'] }}</span></div>
                @endforeach
            </div>
        </section>

        {{-- Audience profile --}}
        <div class="mk-grid two">
            <section class="mk-card">
                <div class="mk-h"><h3>🎯 Who reads bd3schools</h3></div>
                <div class="mk-rows">
                    @foreach ([['BCS and government job candidates', 'Ages 21–32, graduates preparing for BCS, bank, NTRCA and primary exams'], ['University admission students', 'HSC students preparing for DU, JU, RU, CU, GST and engineering admission'], ['Study abroad seekers', 'Students comparing countries, scholarships, IELTS and costs'], ['Daily learners', 'Daily quiz, current affairs and model test users who come back every day']] as [$who, $what])
                        <div style="padding:.7rem .85rem;border-radius:.8rem;background:rgba(99,102,241,.05);border:1px solid rgba(99,102,241,.12)">
                            <b style="font-size:.85rem">{{ $who }}</b>
                            <p style="font-size:.76rem;color:#64748b;margin-top:.15rem">{{ $what }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
            <section class="mk-card">
                <div class="mk-h"><h3>✨ Why advertise here</h3></div>
                <div class="mk-rows" style="font-size:.85rem">
                    @foreach (['High-intent audience actively preparing for exams and careers', 'Strong Google presence with thousands of question and notice pages', 'Bangla-first content, trusted by job seekers across all 64 districts', 'Mobile-first app with push notifications and a newsletter', 'Clean, fast pages: no pop-up clutter, brand-safe education content'] as $point)
                        <div style="display:flex;gap:.6rem;align-items:flex-start"><span style="color:#10b981;font-weight:800">✓</span><span>{{ $point }}</span></div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Ad spaces --}}
        <section class="mk-card">
            <div class="mk-h"><h3>📣 Advertising & partnership options</h3></div>
            <div class="mk-ads">
                @foreach ([
                    ['Homepage banner', 'Top banner on the home page, seen by every visitor.', '728×90 · 320×100'],
                    ['In-content native ad', 'Inside question, notice and blog pages, next to what people read.', 'Responsive'],
                    ['Sponsored article', 'An article about your course, book or service, kept on the blog for good.', 'Blog + SEO'],
                    ['Notice page sponsor', 'Your brand on job circular and result pages, at the top of the funnel.', 'Category or site-wide'],
                    ['Push notification', 'One message straight to subscribers\' phones and browsers.', 'Per send'],
                    ['Newsletter sponsor', 'Your offer in the weekly e-mail with notices and current affairs.', 'Per issue'],
                ] as [$name, $desc, $size])
                    <div class="mk-ad"><h4>{{ $name }}</h4><p>{{ $desc }}</p><small>{{ $size }}</small></div>
                @endforeach
            </div>
        </section>

        <section class="mk-cta">
            <h3>Let's work together</h3>
            <p>Prices on request · {{ $site['url'] }} · {{ config('mail.from.address') }}</p>
        </section>
    </div>
</x-filament-panels::page>
