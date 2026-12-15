{{-- The same page head as the English pages, over the full width; with the country's photo where there is one. --}}
@php $photo = $country['slug'] ?? null; @endphp
<header @class(['relative left-1/2 isolate -mt-6 w-screen -translate-x-1/2 overflow-hidden border-b md:-mt-10', 'border-slate-200 bg-slate-50' => ! $photo, 'border-abroad-ink bg-abroad-ink text-white [&_nav]:text-slate-200' => $photo])>
    @if ($photo)
        <img src="/images/abroad/{{ $photo }}.webp" srcset="/images/abroad/{{ $photo }}-800.webp 800w, /images/abroad/{{ $photo }}.webp 1600w" sizes="100vw" alt="" width="1600" height="800" fetchpriority="high" class="absolute inset-0 -z-10 size-full object-cover opacity-50">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-abroad-ink via-abroad-ink/75 to-transparent"></div>
    @endif
    <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
        @include('seo.partials.crumbs')
        <h1 class="max-w-3xl text-3xl leading-snug font-extrabold md:text-5xl md:leading-tight">{{ $heading }}</h1>
        <p @class(['mt-4 max-w-2xl text-lg leading-relaxed', 'text-slate-600' => ! $photo, 'text-slate-100' => $photo])>{{ $lead }}</p>
        <p class="mt-5 inline-flex items-center gap-2 rounded-[5px] bg-abroad-teal px-3 py-1.5 text-sm font-bold text-abroad-ink">@include('seo.abroad.icon', ['name' => 'shield', 'class' => 'size-4'])সর্বশেষ যাচাই: {{ $checked }}</p>
    </div>
</header>
