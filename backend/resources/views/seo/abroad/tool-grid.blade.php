<div class="mt-8 grid gap-6 md:grid-cols-3">
    @foreach ($tools as $slug => [$name, $about, $icon])
        <a href="{{ $link("tools/{$slug}") }}" class="group flex flex-col rounded-[5px] border border-slate-200 bg-white p-6 transition hover:border-abroad-blue hover:shadow-lg">
            <span class="grid size-12 place-items-center rounded-[5px] bg-abroad-teal text-abroad-ink">@include('seo.abroad.icon', ['name' => $icon, 'class' => 'size-6'])</span>
            <h3 class="mt-5 text-lg font-bold">{{ $name }}</h3>
            <p class="mt-2 flex-1 text-[15px] leading-relaxed text-slate-600">{{ $about }}</p>
            <span class="mt-5 inline-flex items-center gap-2 font-bold text-abroad-blue">{{ $t('Open tool') }} @include('seo.abroad.icon', ['name' => 'arrow', 'class' => 'size-4 transition group-hover:translate-x-1'])</span>
        </a>
    @endforeach
</div>
