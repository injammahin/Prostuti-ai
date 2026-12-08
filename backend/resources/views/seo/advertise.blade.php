<div class="mx-auto max-w-5xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')

    <section class="rounded-3xl bg-[#12325c] px-6 py-10 text-white md:px-12 md:py-14">
        <p class="text-xs font-bold uppercase text-amber-200">{{ $advertise['badge'][0] }}</p>
        <h1 class="mt-3 max-w-3xl text-[1.75rem] leading-tight font-extrabold md:text-[2.6rem]">{{ $advertise['tagline'][0] }}</h1>
        <p class="mt-4 max-w-3xl leading-relaxed">{{ $advertise['intro'][0] }}</p>
        <p class="bn mt-3 max-w-3xl leading-relaxed text-sky-50" lang="bn">{{ $advertise['intro'][1] }}</p>
        @if ($phone)
            <a href="tel:{{ str_replace([' ', '-'], '', $phone) }}" class="mt-6 inline-block rounded-full bg-amber-400 px-5 py-2.5 font-bold text-[#0b1f3a]">{{ $phone }}</a>
        @endif
    </section>

    <ul class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach ($advertise['stats'] as [$value, $label])
            <li class="card p-4 text-center"><strong class="block text-2xl text-primary">{{ $value }}</strong><span class="text-sm text-muted-foreground">{{ $label[0] }} · <span lang="bn">{{ $label[1] }}</span></span></li>
        @endforeach
    </ul>
    <p class="mt-3 text-center text-xs text-muted-foreground">{{ $advertise['statsNote'][0] }}</p>

    <h2 class="mt-12 text-2xl font-extrabold">Who you will reach</h2>
    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach ($advertise['audience'] as [$icon, $name, $text])
            <div class="card p-5"><h3 class="font-bold">{{ $name[0] }}</h3><p class="mt-1 text-sm text-muted-foreground">{{ $text[0] }}</p></div>
        @endforeach
    </div>

    <h2 class="mt-12 text-2xl font-extrabold">Advertising options · বিজ্ঞাপনের ধরন</h2>
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($advertise['formats'] as [$icon, $name, $text])
            <div class="card p-5"><h3 class="font-bold">{{ $name[0] }}</h3><p class="mt-1 text-sm text-muted-foreground">{{ $text[0] }}</p><p class="bn mt-1 text-sm text-muted-foreground" lang="bn">{{ $text[1] }}</p></div>
        @endforeach
    </div>

    <h2 class="mt-12 text-2xl font-extrabold">A great fit for</h2>
    <ul class="mt-4 list-disc pl-5">
        @foreach ($advertise['idealFor'] as $item)
            <li>{{ $item[0] }}</li>
        @endforeach
    </ul>

    <h2 class="mt-12 text-2xl font-extrabold">How it works</h2>
    <ol class="mt-4 list-decimal space-y-2 pl-5">
        @foreach ($advertise['steps'] as [$name, $text])
            <li><strong>{{ $name[0] }}:</strong> {{ $text[0] }}</li>
        @endforeach
    </ol>

    <h2 class="mt-12 text-2xl font-extrabold">Our advertising policy</h2>
    <ul class="mt-4 list-disc space-y-2 pl-5">
        @foreach ($advertise['policy'] as $rule)
            <li>{{ $rule[0] }}</li>
        @endforeach
    </ul>

    <section class="card mt-12 p-6 text-center md:p-10">
        <h2 class="text-2xl font-extrabold">Let's plan your campaign</h2>
        <p class="mx-auto mt-2 max-w-xl text-muted-foreground">{{ $advertise['cta'][0] }}</p>
        <p class="mt-5 text-lg font-bold">
            @if ($phone)
                Call: <a href="tel:{{ str_replace([' ', '-'], '', $phone) }}" class="text-primary">{{ $phone }}</a>
            @endif
            @if ($email)
                <br>Email: <a href="mailto:{{ $email }}" class="text-primary">{{ $email }}</a>
            @endif
        </p>
    </section>
</div>
