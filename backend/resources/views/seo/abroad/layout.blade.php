{{-- bd3schools Abroad: its own header, footer and phone tab bar around every /study-abroad page, English and Bangla. --}}
@php
    $menu = ['scholarships' => 'Scholarships', 'tests' => 'English tests', 'compare' => 'Compare', 'tools' => 'Tools', 'guides' => 'Guides', 'resources' => 'Official links'];
    $tabs = [['home', 'Home', $link('')], ['globe', 'Countries', $link('').'#countries'], ['book', 'Guides', $link('guides')], ['award', 'Scholarships', $link('scholarships')], ['calculator', 'Tools', $link('tools')]];
@endphp
<div @class(['abroad bg-white pb-16 text-abroad-ink lg:pb-0', 'bn' => ! $english]) lang="{{ $english ? 'en' : 'bn' }}">
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-2 px-4">
            <a href="{{ $link('') }}" class="mr-3 flex items-center gap-2.5 text-lg font-extrabold tracking-tight whitespace-nowrap">
                <img src="/images/abroad/logo.webp" alt="" width="205" height="166" fetchpriority="high" class="h-11 w-auto">
                <span class="text-[17px] leading-[1.05] font-sans">bd3schools<span class="block text-abroad-blue">Abroad</span></span>
            </a>
            <nav class="hidden flex-1 items-center text-[15px] font-semibold lg:flex" aria-label="Study abroad">
                <div class="group flex h-16 items-center" data-menu>
                    <a href="{{ $link('') }}#countries" aria-haspopup="true" class="flex items-center gap-1 rounded-[5px] px-3 py-2 group-hover:bg-slate-100">{{ $t('Countries') }}@include('seo.abroad.icon', ['name' => 'chevron', 'class' => 'size-4 transition duration-200 group-focus-within:rotate-180 group-hover:rotate-180'])</a>
                    <div class="invisible absolute inset-x-0 top-full -translate-y-1 border-b border-slate-200 bg-white opacity-0 shadow-xl transition duration-200 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                        <ul class="mx-auto grid max-w-6xl grid-cols-4 gap-2 px-4 py-6">
                            @foreach ($nav as $item)
                                <li><a href="{{ $item['url'] }}" class="flex items-center gap-3 rounded-[5px] p-3 hover:bg-slate-100">
                                    <img src="/images/abroad/flags/{{ $item['slug'] }}.svg" alt="" width="36" height="24" loading="lazy" class="h-6 w-9 rounded-[3px] object-cover ring-1 ring-slate-200">
                                    <span>{{ $item['name'] }}<span class="block text-xs font-medium text-slate-500">{{ $t('Work:') }} {{ $item['quick']['work'] }}</span></span></a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @foreach ($menu as $href => $label)
                    <a href="{{ $link($href) }}" @class(['rounded-[5px] px-3 py-2 whitespace-nowrap hover:bg-slate-100', 'text-abroad-blue' => str_starts_with($here, $link($href))]) @if (str_starts_with($here, $link($href))) aria-current="page" @endif>{{ $t($label) }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-2 text-sm font-semibold">
                <a href="{{ $switchTo }}" class="rounded-[5px] border border-slate-300 px-3 py-2 hover:border-abroad-blue" lang="{{ $english ? 'bn' : 'en' }}">{{ $english ? 'বাংলা' : 'English' }}</a>
                <a href="/login" class="hidden rounded-[5px] bg-abroad-ink px-4 py-2 text-white hover:bg-abroad-blue sm:block">{{ $t('Log in') }}</a>
            </div>
        </div>
    </header>

    @yield('content')

    <div data-helpful class="mt-14"></div>
    <div data-alerts class="mt-14"></div>

    <footer class="bg-abroad-ink text-slate-300">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="flex items-center gap-3 font-sans text-lg leading-[1.1] font-extrabold text-white"><span class="rounded-[5px] bg-white p-1.5"><img src="/images/abroad/logo.webp" alt="" width="205" height="166" loading="lazy" class="h-11 w-auto"></span><span>bd3schools<span class="block text-abroad-teal">Abroad</span></span></p>
                <p class="mt-3 text-sm leading-relaxed">{{ $t('Free guides for students who want to study in another country. We do not sell admission or visa services.') }}</p>
                <p class="mt-4 text-sm">{!! \App\Services\PublicPage::emailLink('bd3schools@gmail.com', 'text-white underline underline-offset-4') !!}</p>
            </div>
            <nav aria-label="{{ $t('Countries') }}"><p class="font-bold text-white">{{ $t('Countries') }}</p><ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">@foreach ($nav as $item)<li><a href="{{ $item['url'] }}" class="hover:text-white">{{ $item['name'] }}</a></li>@endforeach</ul></nav>
            <nav aria-label="{{ $t('Plan') }}"><p class="font-bold text-white">{{ $t('Plan') }}</p><ul class="mt-3 space-y-2 text-sm">@foreach ($menu as $href => $label)<li><a href="{{ $link($href) }}" class="hover:text-white">{{ $t($label) }}</a></li>@endforeach</ul></nav>
            <nav aria-label="bd3schools"><p class="font-bold text-white">bd3schools</p><ul class="mt-3 space-y-2 text-sm"><li><a href="/" class="hover:text-white">{{ $t('Main website') }}</a></li><li><a href="/about" class="hover:text-white">{{ $t('About us') }}</a></li><li><a href="/editorial-policy" class="hover:text-white">{{ $t('Editorial policy') }}</a></li><li><a href="/contact" class="hover:text-white">{{ $t('Contact') }}</a></li><li><a href="/privacy" class="hover:text-white">{{ $t('Privacy') }}</a></li></ul></nav>
        </div>
        <p class="border-t border-white/10 px-4 py-5 text-center text-xs leading-relaxed text-slate-400">{{ $t('General information, not immigration or legal advice. Rules and fees change, so confirm on the official website before you apply.') }} {{ $t('Country photos are credited on each guide. Home page photo:') }} <a href="https://commons.wikimedia.org/wiki/File:Suzzallo_Reading_Room_University_of_Washington_restoration_Seattle_Washington_2026.jpg" target="_blank" rel="noopener nofollow" class="underline">Suzzallo Library by Guywelch2000</a>, CC BY 4.0, cropped.</p>
    </footer>

    <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-slate-200 bg-white pb-[env(safe-area-inset-bottom)] text-[11px] font-semibold text-slate-600 lg:hidden" aria-label="Quick menu">
        @foreach ($tabs as [$icon, $label, $href])
            <a href="{{ $href }}" @class(['flex flex-col items-center gap-1 py-2.5', 'text-abroad-blue' => $here === $href])>@include('seo.abroad.icon', ['name' => $icon]){{ $t($label) }}</a>
        @endforeach
    </nav>
</div>
