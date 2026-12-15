<div class="mx-auto max-w-6xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.35rem] leading-tight font-bold md:text-[1.7rem]">Blog</h1>
    <p class="mt-1 text-sm text-muted-foreground">Guides, syllabus breakdowns and exam strategy for BCS and govt job exams.</p>
    <nav class="mt-4 flex flex-wrap gap-2 text-sm font-semibold" aria-label="Blog topics">@foreach ($posts->groupBy('category') as $key => $own)<a href="#{{ $key }}" class="rounded-full border px-3 py-1.5">{{ $own->first()['category_label'] }} ({{ $own->count() }})</a>@endforeach</nav>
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
