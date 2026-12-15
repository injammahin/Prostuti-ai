<ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
    @foreach ($topics as $key => [$label, $english])
        <li>
            <a href="/study-abroad/{{ $country['slug'] }}/{{ $key }}" @class(['flex h-full flex-col rounded-xl border p-3 transition', 'border-abroad-ink bg-abroad-ink text-white' => ($topic ?? null) === $key, 'border-slate-200 bg-white text-slate-900 hover:border-slate-400' => ($topic ?? null) !== $key])>
                <span class="text-sm font-bold">{{ $label }}</span>
                <span @class(['text-[11px] font-medium', 'text-slate-300' => ($topic ?? null) === $key, 'text-slate-500' => ($topic ?? null) !== $key])>{{ $english }}</span>
            </a>
        </li>
    @endforeach
</ul>
