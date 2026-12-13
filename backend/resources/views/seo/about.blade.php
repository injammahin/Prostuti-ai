@php $verify = collect($section['sections'])->firstWhere(0, 'How we verify answers'); @endphp
<div class="mx-auto max-w-5xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')

    <section class="rounded-3xl bg-[#1b63a8] px-6 py-10 text-white md:px-12 md:py-14">
        <p class="text-sm font-semibold uppercase text-sky-100">{{ $section['title'][0] }}</p>
        <h1 class="mt-2 max-w-3xl text-[1.7rem] leading-tight font-extrabold md:text-[2.5rem]">{{ $about['tagline'][0] }}</h1>
        <p class="mt-4 max-w-3xl leading-relaxed">{{ $about['intro'][0] }}</p>
        <p class="bn mt-3 max-w-3xl leading-relaxed text-sky-50" lang="bn">{{ $about['intro'][1] }}</p>
    </section>

    <ul class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($about['highlights'] as [$big, $small])
            <li class="card p-4 text-center"><strong class="block text-lg text-primary">{{ $big[0] }}</strong><span class="text-sm text-muted-foreground">{{ $small[0] }}</span></li>
        @endforeach
    </ul>

    <section class="card mt-10 p-6 md:p-9">
        <p class="text-xs font-bold text-amber-700">NEW · নতুন</p>
        <h2 class="mt-1 text-xl font-extrabold">{{ $about['launch']['title'][0] }}</h2>
        <p class="mt-2 leading-relaxed">{{ $about['launch']['text'][0] }}</p>
        <p class="bn mt-2 leading-relaxed text-muted-foreground" lang="bn">{{ $about['launch']['text'][1] }}</p>
        <ul class="mt-3 list-disc pl-5">@foreach ($about['launch']['points'] as $point)<li>{{ $point[0] }}</li>@endforeach</ul>
        <a href="{{ $about['launch']['link'][0] }}" class="mt-4 inline-block font-semibold text-primary">{{ $about['launch']['link'][1][0] }} →</a>
    </section>

    <h2 class="mt-12 text-2xl font-extrabold">What you get, for free</h2>
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($about['offers'] as [$icon, $name, $text, $to])
            <a href="{{ $to }}" class="card block p-5"><h3 class="font-bold">{{ $name[0] }}</h3><p class="mt-1 text-sm text-muted-foreground">{{ $text[0] }}</p></a>
        @endforeach
    </div>

    @isset($about['founder'])
        @php $founder = $about['founder']; @endphp
        <h2 class="mt-12 text-2xl font-extrabold">Who is behind bd3schools</h2>
        <section class="card mt-5 flex flex-col gap-6 p-6 md:flex-row md:p-8">
            <img src="{{ $founder['photo'] }}" alt="{{ $founder['name'] }}" width="160" height="160" loading="lazy" class="size-36 shrink-0 rounded-3xl object-cover">
            <div>
                <h3 class="text-xl font-extrabold">{{ $founder['name'] }}</h3>
                <p class="font-semibold text-primary">{{ $founder['role'][0] }}</p>
                <p class="mt-3 leading-relaxed">{{ $founder['bio'][0] }}</p>
                <p class="bn mt-2 leading-relaxed text-muted-foreground" lang="bn">{{ $founder['bio'][1] }}</p>
                <a href="{{ $founder['linkedin'] }}" rel="noreferrer" class="mt-3 inline-block font-semibold text-primary">{{ $founder['name'] }} on LinkedIn →</a>
            </div>
        </section>
    @endisset

    @if (! empty($about['team']))
        <h2 class="mt-12 text-2xl font-extrabold" id="team">Our team</h2>
        <p class="mt-2 text-muted-foreground">The people who write, check and design everything on bd3schools. <a href="/editorial-policy" class="font-semibold text-primary">How we write and check content →</a></p>
        <div class="mt-5 grid gap-4 md:grid-cols-2">
            @foreach ($about['team'] as $member)
                <article class="card flex gap-4 p-5" id="team-{{ $member['slug'] }}">
                    @if (! empty($member['photo']))
                        <img src="{{ $member['photo'] }}" alt="{{ $member['name'] }}" width="56" height="56" loading="lazy" class="size-14 shrink-0 rounded-2xl object-cover">
                    @else
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-primary text-xl font-extrabold text-white" aria-hidden="true">{{ mb_substr($member['name'], 0, 1) }}</span>
                    @endif
                    <div>
                        <h3 class="font-extrabold">{{ $member['name'] }}</h3>
                        <p class="text-sm font-semibold text-primary">{{ $member['role'][0] }}</p>
                        <p class="mt-2 text-sm leading-relaxed">{{ $member['bio'][0] }}</p>
                        <p class="bn mt-1 text-sm leading-relaxed text-muted-foreground" lang="bn">{{ $member['bio'][1] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if ($verify)
        <h2 class="mt-12 text-2xl font-extrabold">{{ $verify[0] }}</h2>
        <ol class="mt-4 list-decimal space-y-2 pl-5 leading-relaxed">@foreach ($verify[2] as $item)<li>{{ $item[0] }}</li>@endforeach</ol>
    @endif

    <h2 class="mt-12 text-2xl font-extrabold">Our promises to you</h2>
    <div class="mt-5 grid gap-4 md:grid-cols-2">
        @foreach ($about['promises'] as [$head, $text])
            <div class="card p-5"><h3 class="font-bold">{{ $head[0] }}</h3><p class="mt-1 text-sm text-muted-foreground">{{ $text[0] }}</p></div>
        @endforeach
    </div>

    <h2 class="mt-12 text-2xl font-extrabold">Common questions</h2>
    <div class="mt-5 space-y-3">
        @foreach ($about['faq'] as [$question, $answer])
            <div class="card p-5">
                <h3 class="font-semibold">{{ $question[0] }}</h3>
                <p class="mt-2 leading-relaxed">{{ $answer[0] }}</p>
                <p class="bn mt-1 text-sm text-muted-foreground" lang="bn">{{ $question[1] }} {{ $answer[1] }}</p>
            </div>
        @endforeach
    </div>

    <section class="card mt-12 p-6 text-center md:p-10">
        <h2 class="text-2xl font-extrabold">Talk to us</h2>
        <p class="mt-2 text-muted-foreground">Questions, a wrong answer, or an idea for the site? We read every message.</p>
        <p class="mt-4 space-x-4">
            @if ($email)<a href="mailto:{{ $email }}" class="font-semibold text-primary">{{ $email }}</a>@endif
            @if ($facebook)<a href="{{ $facebook }}" rel="noreferrer" class="font-semibold text-primary">Facebook: bd3schools</a>@endif
            <a href="/advertise" class="font-semibold text-primary">Advertise with us</a>
        </p>
    </section>

    <p class="mt-6 text-center text-xs text-muted-foreground">Last updated: {{ \Illuminate\Support\Carbon::parse($updated)->format('j F Y') }}</p>
</div>
