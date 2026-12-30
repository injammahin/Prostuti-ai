<div class="mx-auto max-w-6xl px-4 py-6 md:py-10">
    <article class="mx-auto max-w-3xl" lang="{{ $post['lang'] }}">
        @include('seo.partials.crumbs')
        <h1 class="bn mt-3 text-[1.75rem] leading-snug font-bold text-balance md:text-[2.4rem]">{{ $post['title'] }}</h1>
        <p class="bn mt-3 text-base text-muted-foreground md:text-lg">{{ $post['excerpt'] }}</p>
        @php
            $writer ??= null;
            $reviewer ??= null;
            $publishedOn = \Illuminate\Support\Carbon::parse($post['published_at']);
            $updatedOn = $post['updated_at'] ? \Illuminate\Support\Carbon::parse($post['updated_at']) : null;
        @endphp
        <p class="mt-3 text-xs text-muted-foreground">লিখেছেন <a href="{{ $writer ? '/about#team-'.$writer['slug'] : '/about' }}" class="font-semibold hover:underline" rel="author">{{ $post['author'] }}</a>@if ($writer) ({{ $writer['role'][0] }})@endif @if ($reviewer && $reviewer['name'] !== $post['author'])· যাচাই করেছেন <a href="/about#team-{{ $reviewer['slug'] }}" class="font-semibold hover:underline">{{ $reviewer['name'] }}</a> @endif· <time datetime="{{ $post['published_at'] }}">{{ $publishedOn->format('j F Y') }}</time>@if ($updatedOn && $updatedOn->isAfter($publishedOn->copy()->endOfDay())) · Updated <time datetime="{{ $post['updated_at'] }}">{{ $updatedOn->format('j F Y') }}</time>@endif</p>
        @if ($post['cover_image'])
            <img src="{{ $post['cover_image'] }}" alt="{{ $post['title'] }}" width="1200" height="670" fetchpriority="high" class="mt-6 aspect-[1200/670] w-full rounded-2xl object-cover">
        @endif
        @include('seo.partials.share', ['path' => "/blog/{$post['slug']}", 'title' => $post['title']])
        <div class="article bn mt-8">{!! $post['body'] !!}</div>
        @include('seo.partials.live-exam-promo')
        @if ($post['attachments'])
            <h2 class="mt-8 text-lg font-bold">Downloads</h2>
            <ul class="mt-2 space-y-2">@foreach ($post['attachments'] as $file)<li><a href="{{ $file['url'] }}" class="font-semibold text-primary">{{ $file['title'] }}</a> ({{ $file['type'] }})</li>@endforeach</ul>
        @endif
    </article>
    @if ($notices ?? [])
        <section class="mx-auto mt-10 max-w-3xl">
            <h2 class="text-lg font-bold">Latest notices <span class="bn font-semibold text-muted-foreground" lang="bn">(সর্বশেষ নোটিশ)</span></h2>
            <ul class="mt-3 space-y-2">
                @foreach ($notices as $item)
                    <li><a href="/notices/{{ $item['slug'] }}" class="card lift block p-3.5 font-semibold text-primary"><span class="bn" lang="bn">{{ $item['heading'] ?? $item['title'] }}</span></a></li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm"><a href="/notices" class="font-semibold text-primary">All notices <span class="bn" lang="bn">(সব নোটিশ)</span> ›</a></p>
        </section>
    @endif
    @if ($related)
        <section class="mt-14">
            <h2 class="text-lg font-bold">Read next</h2>
            <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $other)
                    <li class="card p-5"><a href="{{ $other['url'] }}" class="bn font-bold" lang="{{ $other['lang'] }}">{{ $other['title'] }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
