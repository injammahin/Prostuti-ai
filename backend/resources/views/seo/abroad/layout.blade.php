{{-- bd3schools Abroad: its own header, footer and phone tab bar around every /study-abroad page, English and Bangla. --}}
@php
    $english = str_starts_with($here, '/study-abroad/en');
    $home = '/study-abroad/en';
    $menu = ['/scholarships' => 'Scholarships', '/tests' => 'English tests', '/compare' => 'Compare', '/tools' => 'Tools', '/resources' => 'Official links'];
    $tabs = [['home', 'Home', $home], ['globe', 'Countries', "{$home}#countries"], ['columns', 'Compare', "{$home}/compare"], ['award', 'Scholarships', "{$home}/scholarships"], ['calculator', 'Tools', "{$home}/tools"]];
@endphp
<div class="abroad bg-white pb-16 text-abroad-ink lg:pb-0">
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 font-sans backdrop-blur-md" lang="en">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-2 px-4">
            <a href="{{ $home }}" class="mr-3 flex items-center gap-2.5 text-lg font-extrabold tracking-tight whitespace-nowrap">
                <span class="grid size-9 place-items-center rounded-[5px] bg-abroad-blue text-white">@include('seo.abroad.icon', ['name' => 'plane', 'class' => 'size-[18px]'])</span>
                <span>bd3schools <span class="text-abroad-blue">Abroad</span></span>
            </a>
            <nav class="hidden flex-1 items-center text-[15px] font-semibold lg:flex" aria-label="Study abroad">
                <details class="group" data-menu>
                    <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-[5px] px-3 py-2 hover:bg-slate-100 [&::-webkit-details-marker]:hidden">Countries <span class="text-xs transition group-open:rotate-180" aria-hidden="true">▾</span></summary>
                    <div class="absolute inset-x-0 top-full border-b border-slate-200 bg-white shadow-xl">
                        <ul class="mx-auto grid max-w-6xl grid-cols-4 gap-2 px-4 py-6">
                            @foreach ($nav as $item)
                                <li><a href="{{ $item['url'] }}" class="flex items-center gap-3 rounded-[5px] p-3 hover:bg-slate-100">
                                    <img src="/images/abroad/flags/{{ $item['slug'] }}.svg" alt="" width="36" height="24" loading="lazy" class="h-6 w-9 rounded-[3px] object-cover ring-1 ring-slate-200">
                                    <span>{{ $item['name'] }}<span class="block text-xs font-medium text-slate-500">Work: {{ $item['quick']['work'] }}</span></span></a></li>
                            @endforeach
                        </ul>
                    </div>
                </details>
                @foreach ($menu as $href => $label)
                    <a href="{{ $home.$href }}" @class(['rounded-[5px] px-3 py-2 whitespace-nowrap hover:bg-slate-100', 'text-abroad-blue' => str_starts_with($here, $home.$href)]) @if (str_starts_with($here, $home.$href)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-2 text-sm font-semibold">
                <a href="{{ $english ? $bangla : $home }}" class="rounded-[5px] border border-slate-300 px-3 py-2 hover:border-abroad-blue" lang="{{ $english ? 'bn' : 'en' }}">{{ $english ? 'বাংলা' : 'English' }}</a>
                <a href="/login" class="hidden rounded-[5px] bg-abroad-ink px-4 py-2 text-white hover:bg-abroad-blue sm:block">Log in</a>
            </div>
        </div>
    </header>

    @yield('content')

    <div data-helpful class="mt-14"></div>
    <div data-alerts class="mt-14"></div>

    <footer class="bg-abroad-ink font-sans text-slate-300" lang="en">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-lg font-extrabold text-white">bd3schools <span class="text-abroad-teal">Abroad</span></p>
                <p class="mt-3 text-sm leading-relaxed">Free guides for students who want to study in another country. We do not sell admission or visa services.</p>
                <p class="mt-4 text-sm">{!! \App\Services\PublicPage::emailLink('bd3schools@gmail.com', 'text-white underline underline-offset-4') !!}</p>
            </div>
            <nav aria-label="Countries"><p class="font-bold text-white">Countries</p><ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">@foreach ($nav as $item)<li><a href="{{ $item['url'] }}" class="hover:text-white">{{ $item['name'] }}</a></li>@endforeach</ul></nav>
            <nav aria-label="Plan"><p class="font-bold text-white">Plan</p><ul class="mt-3 space-y-2 text-sm">@foreach ($menu as $href => $label)<li><a href="{{ $home.$href }}" class="hover:text-white">{{ $label }}</a></li>@endforeach</ul></nav>
            <nav aria-label="bd3schools"><p class="font-bold text-white">bd3schools</p><ul class="mt-3 space-y-2 text-sm"><li><a href="/" class="hover:text-white">Main website</a></li><li><a href="/about" class="hover:text-white">About us</a></li><li><a href="/editorial-policy" class="hover:text-white">Editorial policy</a></li><li><a href="/contact" class="hover:text-white">Contact</a></li><li><a href="/privacy" class="hover:text-white">Privacy</a></li></ul></nav>
        </div>
        <p class="border-t border-white/10 px-4 py-5 text-center text-xs leading-relaxed text-slate-400">General information, not immigration or legal advice. Rules and fees change, so confirm on the official website before you apply. Photos from Wikimedia Commons, credited on each page.</p>
    </footer>

    <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] font-sans text-[11px] font-semibold text-slate-600 lg:hidden" aria-label="Quick menu" lang="en">
        @foreach ($tabs as [$icon, $label, $href])
            <a href="{{ $href }}" @class(['flex flex-col items-center gap-1 py-2.5', 'text-abroad-blue' => $here === $href])>@include('seo.abroad.icon', ['name' => $icon]){{ $label }}</a>
        @endforeach
    </nav>
</div>
