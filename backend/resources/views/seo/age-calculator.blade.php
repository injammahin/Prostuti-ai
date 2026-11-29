<div class="mx-auto max-w-5xl px-4 py-6 md:py-10">
    @include('seo.partials.crumbs')
    <h1 class="text-[1.45rem] leading-tight font-extrabold md:text-[1.9rem]">সরকারি চাকরির বয়স ক্যালকুলেটর ২০২৬ · Govt Job Age Calculator BD</h1>
    <p class="mt-2 text-sm text-muted-foreground">
        জন্ম তারিখ, শিক্ষাগত যোগ্যতা (SSC থেকে MBBS/Masters) ও জেলা দিয়ে সঠিক বয়স (বছর, মাস, দিন) হিসাব করুন এবং চলমান কোন কোন সরকারি নিয়োগ বিজ্ঞপ্তিতে আবেদন করতে পারবেন তা দেখুন।
    </p>
    @if (!empty($notices))
        <h2 class="mt-6 text-base font-bold">Open Government Job Circulars Checked</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($notices->take(12) as $notice)
                <li>
                    <a href="/notices/{{ $notice['slug'] }}" class="font-medium text-primary hover:underline">{{ $notice['title'] }}</a>
                    @if (!empty($notice['applyUntil']))
                        <span class="text-xs text-muted-foreground"> — Last date: {{ $notice['applyUntil'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
