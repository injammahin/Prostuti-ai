{{-- Shown until React starts, and what search engines read. React then renders the same content. --}}
@if (str_starts_with($page->path, '/study-abroad'))
<main>{!! $page->content() !!}</main>
@else
<div class="flex min-h-dvh flex-col bg-white">
    @if ($announcement)
        {{-- The same bar React shows, so the page does not move when React starts; gone at once for who closed it. --}}
        <div data-announcement="{{ $announcement['text'] }}" @class(['relative z-50 overflow-hidden py-2 pr-10 text-[0.8rem] font-medium whitespace-nowrap md:text-sm', match ($announcement['tone']) { 'success' => 'bg-success text-white', 'warning' => 'bg-amber-500 text-white', default => 'bg-primary text-primary-foreground' }])>
            <div class="overflow-hidden">@if ($announcement['link'])<a href="{{ $announcement['link'] }}">{{ $announcement['text'] }}</a>@else<span>{{ $announcement['text'] }}</span>@endif</div>
        </div>
        <script>try{var b=document.querySelector("[data-announcement]");if(sessionStorage.getItem("bd3schools:announcement-dismissed:"+b.dataset.announcement))b.remove()}catch(e){}</script>
    @endif
    <header class="font-sans" lang="en">
        <div class="relative mx-auto flex h-16 max-w-6xl items-center gap-4 px-4 md:h-[4.5rem]">
            <a href="/" class="text-[1.25rem] font-extrabold tracking-[-0.03em]">bd3schools</a>
            <nav class="ml-auto hidden items-center gap-0.5 whitespace-nowrap xl:flex" aria-label="Main">
                @foreach (['/daily' => 'Daily quiz', '/model-tests' => 'Model tests', '/notices' => 'Notices', '/current-affairs' => 'Current affairs', '/admission' => 'University admission', '/exams' => 'Exams', '/bcs' => 'BCS questions'] as $href => $label)
                    <a href="{{ $href }}" class="shrink-0 rounded-full px-3 py-2 text-sm font-semibold whitespace-nowrap text-muted-foreground">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>
    <main class="server-text min-h-dvh flex-1">{!! $page->content() !!}</main>
    <footer class="mt-16 border-t">
        <nav class="mx-auto flex max-w-6xl flex-wrap gap-x-5 gap-y-2 px-4 py-8 text-sm text-muted-foreground" aria-label="Footer">
            @foreach (['/bcs' => 'BCS questions & solutions', '/ntrca' => 'NTRCA', '/primary-teacher' => 'Primary Teacher', '/bank-jobs' => 'Bank jobs', '/admission' => 'University admission (ভর্তি প্রস্তুতি)', '/current-affairs' => 'Weekly current affairs (সাম্প্রতিক বিষয়াবলি)', '/model-tests' => 'Model tests', '/daily' => 'Daily quiz', '/live-exams' => 'Live exams', '/exams' => 'Exam syllabus & marks', '/notices' => 'Notice board', '/calendar' => 'Exam calendar', '/ajker-tarikh' => 'আজকের তারিখ', '/holidays-2027' => 'সরকারি ছুটির তালিকা ২০২৭', '/calendar-2027' => 'ক্যালেন্ডার ২০২৭', '/districts' => '৬৪ জেলার তথ্য', '/pdf-library' => 'ফ্রি PDF লাইব্রেরি', '/study-abroad/en' => 'Study abroad (বিদেশে উচ্চশিক্ষা)', '/blog' => 'Blog', '/about' => 'About bd3schools', '/contact' => 'Contact', '/privacy' => 'Privacy policy', '/terms' => 'Terms', '/editorial-policy' => 'Editorial policy'] as $href => $label)
                <a href="{{ $href }}">{{ $label }}</a>
            @endforeach
            {!! \App\Services\PublicPage::emailLink('bd3schools@gmail.com') !!}
            <a href="https://www.facebook.com/profile.php?id=61596996627604" target="_blank" rel="noopener">Facebook</a>
        </nav>
    </footer>
</div>
@endif
