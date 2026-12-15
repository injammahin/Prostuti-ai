<div class="mx-auto max-w-6xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    <h1 class="bn text-[1.35rem] leading-tight font-bold md:text-[1.7rem]" lang="bn">বিসিএস ও সরকারি চাকরির প্রস্তুতি ব্লগ</h1>
    <p class="mt-1 text-sm text-muted-foreground">Guides, syllabus breakdowns and exam strategy for BCS and govt job exams.</p>
    <nav class="no-scrollbar mt-5 mb-[4.75rem] flex gap-1.5 overflow-x-auto text-sm font-semibold whitespace-nowrap md:mt-7 md:mb-6" aria-label="Blog topics">@foreach ($posts->groupBy('category') as $key => $own)<a href="#{{ $key }}" class="flex h-9 shrink-0 items-center rounded-full border px-4">{{ $own->first()['category_label'] }} ({{ $own->count() }})</a>@endforeach</nav>
    @if ($lead = $posts->first())
        {{-- The same card as React's LeadPost (BlogCards.jsx). --}}
        <a href="{{ $lead['url'] }}" class="card grid overflow-hidden md:grid-cols-[1.15fr_1fr]">
            @if ($lead['cover_image'])
                <img src="{{ preg_replace('#^/covers/bcs/([^/]+)\.jpg$#', '/covers/bcs/sm/$1.webp', $lead['cover_image']) }}" alt="{{ $lead['title'] }}" width="640" height="357" fetchpriority="high" decoding="async" class="aspect-[1200/670] w-full object-cover md:aspect-auto md:h-full">
            @else
                <div class="hero aspect-[1200/670] w-full md:aspect-auto md:h-full"></div>
            @endif
            <div class="flex flex-col justify-center p-5 md:p-8">
                <p><span class="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary">{{ $lead['category_label'] }}</span></p>
                <h2 class="bn mt-3 text-xl leading-snug font-bold md:text-2xl" lang="{{ $lead['lang'] }}">{{ $lead['title'] }}</h2>
                <p class="bn mt-2 line-clamp-3 text-sm text-muted-foreground md:text-base">{{ $lead['excerpt'] }}</p>
            </div>
        </a>
    @endif
    @foreach ($posts->groupBy('category') as $key => $own)
    <h2 id="{{ $key }}" class="mt-9 scroll-mt-20 text-xl font-bold">{{ $own->first()['category_label'] }}</h2>
    <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($own as $post)
            <li class="card p-5">
                <h3 class="bn font-bold" lang="{{ $post['lang'] }}"><a href="{{ $post['url'] }}">{{ $post['title'] }}</a></h3>
                <p class="bn mt-1.5 text-sm text-muted-foreground">{{ $post['excerpt'] }}</p>
            </li>
        @endforeach
    </ul>
    @endforeach
</div>
