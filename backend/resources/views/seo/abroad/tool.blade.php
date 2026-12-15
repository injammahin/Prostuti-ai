@extends('seo.abroad.layout')
@section('content')
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
            @include('seo.partials.crumbs')
            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight text-balance md:text-5xl">{{ $name }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $about }}</p>
        </div>
    </section>
    <div class="mx-auto max-w-4xl px-4 pt-10">
        <div data-abroad-tool="{{ $slug }}" data-props="{{ json_encode($props, JSON_UNESCAPED_UNICODE) }}" class="min-h-96 rounded-[5px] border border-slate-200 p-5 shadow-sm md:p-8"></div>
        <div class="mt-12 space-y-4 leading-relaxed text-slate-700 [&_h2]:text-2xl [&_h2]:font-extrabold [&_h2]:tracking-tight [&_h2]:text-abroad-ink [&_a]:font-bold [&_a]:text-abroad-blue [&_a]:underline">
            @if ($slug === 'cost-calculator')
                <h2>How to use it</h2>
                <p>Choose a country first. For Canada and the UK the living cost is filled in with the official amount you must show, and the visa fees we could confirm are added for every country. Then type the tuition from your offer letter, because only your university knows that figure.</p>
                <p>To see the total in your own money, enter today's exchange rate from your bank. Banks charge more than the rate you see online, so use the rate they will really give you.</p>
                <h2>Costs students forget</h2>
                <p>Add the English test, application fees, document copies and courier costs, a winter coat if you need one, and the first month's rent plus deposit. These come before your first day of class and they are rarely in any official figure.</p>
            @elseif ($slug === 'ielts-band-calculator')
                <h2>How the overall band is rounded</h2>
                <p>IELTS adds your four scores and divides by four. The result is rounded to the nearest half band. An average that ends in .25 goes up to the next half band, and one that ends in .75 goes up to the next whole band.</p>
                <p>For example, 6.5, 6.5, 5.0 and 7.0 average 6.25, so the overall band is 6.5. Many universities also set a minimum for each part. A good overall band does not help if one part is below that minimum.</p>
                <p>See how IELTS compares with <a href="/study-abroad/en/tests">PTE, Duolingo and GRE</a>.</p>
            @else
                <h2>Why twelve months</h2>
                <p>Each step waits for the one before it. You cannot apply for a visa until your university sends its official form, and it will not send that until you accept an offer and often pay a deposit. Starting a year ahead leaves room for one test retake and one slow office.</p>
                <p>If you have less time, do not skip steps. Choose a later intake. Read the <a href="/study-abroad/en#countries">country guides</a> to see which intakes each country offers.</p>
            @endif
        </div>
    </div>
@endsection
