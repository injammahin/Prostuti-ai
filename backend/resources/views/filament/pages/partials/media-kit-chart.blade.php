{{-- Google-style metric cards that switch lines on the chart, with a hover crosshair and tooltip. --}}
<div x-data="{
        s: @js($chart['series']),
        d: @js($chart['dates']),
        h: null,
        toggle(i) {
            if (! this.s[i].values) return;
            const on = this.s.filter(x => x.on).length;
            if (this.s[i].on && on === 1) return;
            this.s[i].on = ! this.s[i].on;
        },
        clean(i) { return this.s[i].values.filter(v => v > 0) },
        max(i) { return Math.max(...this.s[i].values, 0) || 1 },
        min(i) { const v = this.clean(i); return v.length ? Math.min(...v) : 0 },
        y(i, v) {
            const s = this.s[i];
            if (s.invert) {
                if (! v) return 96;
                const mn = this.min(i), mx = this.max(i);
                return 6 + ((v - mn) / ((mx - mn) || 1)) * 86;
            }
            return 94 - (v / this.max(i)) * 86;
        },
        x(j) { return this.d.length < 2 ? 50 : j / (this.d.length - 1) * 100 },
        line(i) { return this.s[i].values.map((v, j) => (j ? 'L' : 'M') + (this.x(j) * 10).toFixed(1) + ',' + (this.y(i, v) * 2.6).toFixed(1)).join(' ') },
        area(i) { return this.line(i) + ' L1000,260 L0,260 Z' },
        move(e) {
            const r = e.currentTarget.getBoundingClientRect();
            const p = (e.clientX - r.left) / r.width;
            this.h = Math.max(0, Math.min(this.d.length - 1, Math.round(p * (this.d.length - 1))));
        },
        fmt(i, v) {
            const f = this.s[i].format;
            if (f === 'pct') return Number(v).toFixed(2) + '%';
            if (f === 'dec') return v ? Number(v).toFixed(1) : '—';
            return Math.round(v).toLocaleString();
        },
        date(d, long = false) {
            const t = new Date(d + 'T00:00:00');
            return t.toLocaleDateString('en-US', long ? { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' } : { month: 'short', day: 'numeric' });
        },
        ticks() {
            const n = this.d.length, step = Math.max(1, Math.ceil(n / 7));
            return this.d.map((d, j) => ({ d, j })).filter(t => t.j % step === 0);
        },
    }" class="mk-gchart">
    <div class="mk-tiles" style="grid-template-columns: repeat({{ count($chart['series']) }}, minmax(0, 1fr))">
        <template x-for="(m, i) in s" :key="i">
            <button type="button" class="mk-tile" @click="toggle(i)"
                :class="{ 'is-on': m.on, 'is-static': ! m.values }"
                :style="m.on ? `background: linear-gradient(135deg, ${m.color}, ${m.color}cc); border-color: ${m.color}` : `--c: ${m.color}`">
                <span class="mk-tile-top">
                    <span class="mk-check" x-show="m.values"><svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 111.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z" clip-rule="evenodd"/></svg></span>
                    <span x-text="m.label"></span>
                </span>
                <b x-text="m.total"></b>
                <span class="mk-delta" x-show="m.delta !== null" :class="m.good ? 'up' : 'down'">
                    <span x-text="(m.delta >= 0 ? '▲ ' : '▼ ') + Math.abs(m.delta) + '%'"></span>
                    <small>vs previous {{ $days }} days</small>
                </span>
            </button>
        </template>
    </div>

    <div class="mk-plot-wrap" x-show="d.length > 1">
        <div class="mk-plot" @mousemove="move($event)" @mouseleave="h = null">
            <div class="mk-grid-lines"><i></i><i></i><i></i><i></i></div>
            <svg viewBox="0 0 1000 260" preserveAspectRatio="none">
                <defs>
                    @foreach ($chart['series'] as $i => $metric)
                        <linearGradient id="{{ $id }}-fill-{{ $i }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="{{ $metric['color'] }}" stop-opacity=".22"/>
                            <stop offset="1" stop-color="{{ $metric['color'] }}" stop-opacity="0"/>
                        </linearGradient>
                    @endforeach
                </defs>
                @foreach ($chart['series'] as $i => $metric)
                    @if ($metric['values'])
                        <g x-show="s[{{ $i }}].on">
                            <path :d="area({{ $i }})" fill="url(#{{ $id }}-fill-{{ $i }})"/>
                            <path :d="line({{ $i }})" fill="none" stroke="{{ $metric['color'] }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                        </g>
                    @endif
                @endforeach
            </svg>

            <template x-if="h !== null">
                <div>
                    <div class="mk-cross" :style="`left: ${x(h)}%`"></div>
                    <template x-for="(m, i) in s" :key="'d' + i">
                        <span class="mk-point" x-show="m.on && m.values" :style="m.values ? `left: ${x(h)}%; top: ${y(i, m.values[h])}%; --c: ${m.color}` : ''"></span>
                    </template>
                    <div class="mk-tip" :class="{ 'is-right': x(h) > 65 }" :style="`left: ${x(h)}%`">
                        <div class="mk-tip-date" x-text="date(d[h], true)"></div>
                        <template x-for="(m, i) in s" :key="'t' + i">
                            <div class="mk-tip-row" x-show="m.on && m.values">
                                <span><i :style="`background: ${m.color}`"></i><span x-text="m.label.replace('Total ', '').replace('Average ', 'Avg. ')"></span></span>
                                <b x-text="m.values ? fmt(i, m.values[h]) : ''"></b>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
        <div class="mk-xaxis">
            <template x-for="t in ticks()" :key="t.j">
                <span :style="`left: ${x(t.j)}%`" x-text="date(t.d)"></span>
            </template>
        </div>
    </div>
</div>
