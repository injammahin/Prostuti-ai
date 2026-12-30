@php
    use Illuminate\Support\Carbon;

    $parse = fn (?string $iso): ?Carbon => $iso ? Carbon::parse($iso) : null;
    $date = fn (?string $iso): ?string => $iso ? $parse($iso)->format('j F Y') : null;
    $short = fn (?string $iso): ?string => $iso ? $parse($iso)->format('j M Y') : null;
    $dateBn = fn (?string $iso): ?string => $iso ? \App\Services\Bangla::date($parse($iso)) : null;
    $today = now(config('app.student_timezone') ?: 'Asia/Dhaka')->startOfDay();

    $status = $notice['status'] ?? null;
    $state = \App\Models\Notice::STATUSES[$status] ?? null;
    $isOpen = in_array($status, ['open', 'closing'], true);
    $badge = match ($status) {
        'open' => 'bg-success/12 text-success-ink',
        'closing' => 'bg-destructive/10 text-destructive-ink',
        'closed' => 'bg-muted text-muted-foreground',
        'result' => 'bg-info/10 text-info-ink',
        default => 'bg-primary/10 text-primary',
    };

    // How long is left to apply.
    $until = $parse($notice['applyUntil']);
    $daysLeft = $until ? (int) $today->diffInDays($until->copy()->startOfDay(), false) : null;
    $countdown = match (true) {
        $daysLeft === null || ! $isOpen => null,
        $daysLeft <= 0 => ['Last day today', 'আজই শেষ দিন'],
        $daysLeft === 1 => ['1 day left', '১ দিন বাকি'],
        default => ["{$daysLeft} days left", \App\Services\Bangla::digits($daysLeft).' দিন বাকি'],
    };

    $facts = array_values(array_filter([
        $notice['applyUntil'] ? ['icon' => 'clock', 'label' => 'Last date / শেষ তারিখ', 'value' => $short($notice['applyUntil']), 'note' => $countdown ? $countdown[0].' · '.$countdown[1] : null, 'urgent' => $daysLeft !== null && $daysLeft <= 3 && $isOpen] : null,
        $notice['vacancies'] ? ['icon' => 'users', 'label' => 'Total vacancies / মোট পদ', 'value' => $notice['vacancies'], 'note' => $notice['posts'] ? count($notice['posts']).' '.(count($notice['posts']) === 1 ? 'post' : 'posts') : null] : null,
        $notice['applyFrom'] ? ['icon' => 'calendar', 'label' => 'Apply from / আবেদন শুরু', 'value' => $short($notice['applyFrom']), 'note' => null] : null,
        $notice['examDate'] ? ['icon' => 'academic', 'label' => 'Exam date / পরীক্ষা', 'value' => $short($notice['examDate']), 'note' => null] : null,
    ]));

    $details = array_filter([
        'Organization / প্রতিষ্ঠান' => trim($notice['org'].($notice['org_bn'] ? ' ('.$notice['org_bn'].')' : '')),
        'Post / পদের নাম' => $notice['posts'] ? null : $notice['post'],
        'Total vacancies / মোট পদসংখ্যা' => $notice['vacancies'],
        'Eligibility / যোগ্যতা' => $notice['eligibility'],
        'Age limit / বয়সসীমা' => $notice['ageLimit'],
        'Application fee / আবেদন ফি' => $notice['fee'],
        'Application starts / আবেদন শুরু' => $notice['applyFrom'] ? $date($notice['applyFrom']).' ('.$dateBn($notice['applyFrom']).')' : null,
        'Application ends / আবেদনের শেষ তারিখ' => $notice['applyUntil'] ? $date($notice['applyUntil']).' ('.$dateBn($notice['applyUntil']).')' : null,
        'Exam date / পরীক্ষার তারিখ' => $notice['examDate'] ? $date($notice['examDate']).' ('.$dateBn($notice['examDate']).')' : null,
        'Status / অবস্থা' => $state ? "{$state[0]} ({$state[1]})" : null,
    ], filled(...));

    $circular = $notice['circular'];
    $sourceUrl = $notice['url'];
    $sourceIsFile = $sourceUrl && preg_match('#\.(pdf|jpe?g|png)$#i', (string) parse_url($sourceUrl, PHP_URL_PATH));
    $officialHost = $notice['official'] ? preg_replace('#^https?://(www\.)?#', '', rtrim($notice['official']['url'], '/')) : null;
    $initials = mb_strtoupper(mb_substr(preg_replace('/[^\pL\pN]/u', '', $notice['org']), 0, 2));

    $icons = [
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
        'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
        'academic' => 'M4.26 10.147a60.436 60.436 0 0 0-.491 6.347A48.627 48.627 0 0 1 12 20.904a48.627 48.627 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.57 50.57 0 0 0-2.658-.813A59.905 59.905 0 0 1 12 3.493a59.902 59.902 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342',
        'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
        'shield' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z',
        'external' => 'M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25',
        'globe' => 'M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418',
        'briefcase' => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0',
        'list' => 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z',
        'refresh' => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99',
        'arrow' => 'M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3',
        'info' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
    ];
    $icon = fn (string $name, string $class = 'size-5'): string => '<svg class="'.$class.' shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$icons[$name].'"/></svg>';
    $sectionTitle = 'flex items-center gap-2 text-base font-bold md:text-lg';
    $button = 'inline-flex h-12 items-center justify-center gap-2 rounded-xl px-5 text-[0.95rem] font-semibold transition-colors';
@endphp
<div class="mx-auto max-w-3xl px-4 pt-4 pb-28 sm:pb-12 md:pt-8">
    @if ($preview)
        <p class="mb-4 rounded-xl bg-amber-100 px-4 py-2 text-sm font-semibold text-amber-900">Preview — this notice is not published yet. Search engines do not see this page.</p>
    @endif
    <div class="[&_nav]:truncate">@include('seo.partials.crumbs')</div>

    <article>
        {{-- Header --}}
        <header class="card overflow-hidden">
            <div class="bg-linear-to-br from-primary/10 via-primary/5 to-transparent p-4 md:p-6">
                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($state)
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $badge }}"><span class="size-1.5 rounded-full bg-current"></span>{{ $state[0] }} · <span class="bn" lang="bn">{{ $state[1] }}</span></span>
                    @endif
                    @if ($section = \App\Models\Notice::CATEGORIES[$notice['category'] ?? ''] ?? null)
                        <a href="/notices/category/{{ $notice['category'] }}" class="inline-flex rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary hover:bg-primary/15">{{ $section[0] }} · <span class="bn ms-1" lang="bn">{{ $section[1] }}</span></a>
                    @endif
                    <span class="inline-flex rounded-full bg-card px-2.5 py-1 text-xs font-semibold text-muted-foreground ring-1 ring-border">{{ $typeLabel }}</span>
                    @if ($notice['isNew'])
                        <span class="inline-flex rounded-full bg-success/12 px-2.5 py-1 text-xs font-semibold text-success-ink">New</span>
                    @endif
                </div>
                <h1 class="bn mt-3 text-[1.3rem] leading-snug font-bold md:text-[1.75rem]">{{ $notice['heading'] ?? $notice['title'] }}</h1>
                {{-- A circular's heading names the organisation; its own title (and Bangla title) say what it is about. Other notices already have both titles in the heading. --}}
                @if ($notice['type'] === 'circular' || ! $notice['heading'])
                    @if ($notice['heading'])
                        <p class="mt-1.5 font-semibold text-foreground/80">{{ $notice['title'] }}</p>
                    @endif
                    @if ($notice['title_bn'])
                        <p class="bn mt-1 font-semibold text-foreground/80" lang="bn">{{ $notice['title_bn'] }}</p>
                    @endif
                @endif
                <div class="mt-4 flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary text-sm font-extrabold text-primary-foreground">{{ $initials }}</span>
                    <div class="min-w-0 text-sm">
                        <p class="truncate font-semibold">{{ $notice['org'] }}@if ($notice['org_bn']) <span class="bn text-muted-foreground" lang="bn">· {{ $notice['org_bn'] }}</span>@endif</p>
                        <p class="text-xs text-muted-foreground">Published / প্রকাশ: <time datetime="{{ $notice['published'] }}">{{ $date($notice['published']) }}</time>@if ($notice['updated']) · Updated / হালনাগাদ: <time datetime="{{ $notice['updated'] }}">{{ $date($notice['updated']) }}</time>@endif</p>
                    </div>
                </div>
            </div>

            {{-- Key facts --}}
            @if ($facts)
                <dl class="grid grid-cols-2 gap-px border-t bg-border md:grid-cols-4">
                    @foreach ($facts as $fact)
                        <div class="bg-card p-3.5 md:p-4">
                            <dt class="flex items-center gap-1.5 text-[0.7rem] font-semibold tracking-wide text-muted-foreground uppercase">{!! $icon($fact['icon'], 'size-4') !!}<span class="truncate">{{ $fact['label'] }}</span></dt>
                            <dd @class(['mt-1 text-lg leading-tight font-extrabold', 'text-destructive-ink' => $fact['urgent'] ?? false])>{{ $fact['value'] }}</dd>
                            @if ($fact['note'])
                                <dd @class(['mt-0.5 text-xs font-semibold', 'text-destructive-ink' => $fact['urgent'] ?? false, 'text-muted-foreground' => ! ($fact['urgent'] ?? false)])>{{ $fact['note'] }}</dd>
                            @endif
                        </div>
                    @endforeach
                </dl>
            @endif

            {{-- Main actions --}}
            @if (($notice['applyUrl'] && $isOpen) || $circular || $sourceUrl)
                <div class="grid gap-2 border-t p-4 sm:grid-cols-2 md:p-5">
                    @if ($notice['applyUrl'] && $isOpen)
                        <a href="{{ $notice['applyUrl'] }}" target="_blank" rel="noopener nofollow" class="{{ $button }} bg-primary text-primary-foreground hover:bg-primary/90">{!! $icon('external') !!} Apply online / অনলাইনে আবেদন</a>
                    @endif
                    @if ($circular || $sourceIsFile)
                        <a href="{{ $circular['url'] ?? $sourceUrl }}" target="_blank" rel="noopener" class="{{ $button }} border bg-card hover:border-primary/40 hover:text-primary">{!! $icon('document') !!} Official circular / মূল বিজ্ঞপ্তি</a>
                    @elseif ($sourceUrl)
                        <a href="{{ $sourceUrl }}" target="_blank" rel="noopener" class="{{ $button }} border bg-card hover:border-primary/40 hover:text-primary">{!! $icon('shield') !!} Official source / অফিসিয়াল সূত্র</a>
                    @endif
                    @if ($isOpen)<a href="/photo-signature-resizer" class="{{ $button }} border bg-card hover:border-primary/40 hover:text-primary">Photo &amp; signature resizer / ছবি ও স্বাক্ষর রিসাইজ</a>@endif
                </div>
            @endif
        </header>

        {{-- Free preparation for this exam: one tap with Google, then straight into it. --}}
        @if ($prep)
        <a href="/prepare/{{ $prep['slug'] }}?{{ http_build_query(array_filter(['from' => $notice['slug'], 'post' => $prep['post']])) }}" rel="nofollow" class="group mt-4 flex items-center gap-3 rounded-2xl bg-linear-to-r from-primary to-primary/85 p-4 text-primary-foreground shadow-md transition-transform active:scale-[0.99]">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/15">{!! $icon('academic', 'size-6') !!}</span>
            <span class="min-w-0 flex-1">
                <span class="block text-[0.7rem] font-bold tracking-wide uppercase opacity-80">Free practice · <span class="bn" lang="bn">ফ্রি প্রস্তুতি</span></span>
                <span class="block leading-snug font-bold">{{ $prep['title'] }}</span>
                <span class="bn block text-sm opacity-90" lang="bn">{{ $prep['title_bn'] }} — বিগত প্রশ্ন ও মডেল টেস্ট</span>
            </span>
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-white text-primary transition-transform group-hover:translate-x-0.5" aria-hidden="true">{!! $icon('arrow', 'size-4') !!}</span>
        </a>
        @endif

        {{-- Summary --}}
        <section class="mt-5">
            <h2 class="{{ $sectionTitle }}">{!! $icon('info', 'size-5 text-primary') !!} Summary <span class="bn font-semibold text-muted-foreground" lang="bn">(সারসংক্ষেপ)</span></h2>
            <p class="mt-2 leading-relaxed whitespace-pre-line">{{ $notice['summary'] }}</p>
            @if ($notice['summary_bn'])
                <p class="bn mt-3 rounded-xl bg-secondary/60 p-3.5 leading-relaxed whitespace-pre-line" lang="bn">{{ $notice['summary_bn'] }}</p>
            @endif
        </section>

        @include('seo.partials.signin', ['topic' => implode(' ', array_filter([$notice['title'] ?? null, $notice['title_bn'] ?? null, $notice['org'] ?? null, $notice['exam'] ?? null]))])

        {{-- Posts --}}
        @if ($notice['posts'])
            <section class="mt-6">
                <h2 class="{{ $sectionTitle }}">{!! $icon('briefcase', 'size-5 text-primary') !!} Posts and vacancies <span class="bn font-semibold text-muted-foreground" lang="bn">(পদ ও পদসংখ্যা)</span></h2>
                <ul class="mt-3 divide-y overflow-hidden rounded-2xl border bg-card">
                    @foreach ($notice['posts'] as $post)
                        <li class="flex items-center gap-3 px-4 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold leading-snug">{{ $post['name'] }}</p>
                                @if (filled($post['grade'] ?? null))
                                    <p class="mt-0.5 text-xs text-muted-foreground">Grade / গ্রেড: {{ $post['grade'] }}</p>
                                @endif
                            </div>
                            @if (filled($post['vacancies'] ?? null))
                                <span class="shrink-0 rounded-lg bg-primary/10 px-2.5 py-1 text-sm font-bold text-primary">{{ $post['vacancies'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- All details --}}
        <section class="mt-6">
            <h2 class="{{ $sectionTitle }}">{!! $icon('list', 'size-5 text-primary') !!} At a glance <span class="bn font-semibold text-muted-foreground" lang="bn">(এক নজরে)</span></h2>
            <dl class="mt-3 divide-y overflow-hidden rounded-2xl border bg-card">
                @foreach ($details as $label => $value)
                    <div class="px-4 py-3 sm:grid sm:grid-cols-5 sm:gap-4">
                        <dt class="text-xs font-semibold text-muted-foreground sm:col-span-2 sm:text-sm sm:font-medium">{{ $label }}</dt>
                        <dd class="mt-0.5 font-semibold whitespace-pre-line sm:col-span-3 sm:mt-0">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- How to apply --}}
        @if ($notice['howToApply'])
            <section class="mt-6">
                <h2 class="{{ $sectionTitle }}">{!! $icon('document', 'size-5 text-primary') !!} How to apply <span class="bn font-semibold text-muted-foreground" lang="bn">(আবেদনের নিয়ম)</span></h2>
                <ol class="mt-3 space-y-3 [counter-reset:step]">@foreach ($notice['howToApply'] as $step)<li class="relative rounded-xl border bg-card py-3 pr-4 pl-12 leading-relaxed [counter-increment:step] before:absolute before:top-3 before:left-3 before:grid before:size-6 before:place-items-center before:rounded-full before:bg-primary before:text-xs before:font-bold before:text-primary-foreground before:content-[counter(step)]">{{ $step }}</li>@endforeach</ol>
            </section>
        @endif

        {{-- Updates on the same circular --}}
        @if ($notice['changes'])
            <section class="mt-6">
                <h2 class="{{ $sectionTitle }}">{!! $icon('refresh', 'size-5 text-primary') !!} Updates <span class="bn font-semibold text-muted-foreground" lang="bn">(হালনাগাদ তথ্য)</span></h2>
                <ol class="mt-3 space-y-3 border-l-2 border-primary/30 pl-4">
                    @foreach (array_reverse($notice['changes']) as $change)
                        <li class="relative before:absolute before:top-1.5 before:-left-[1.3rem] before:size-2.5 before:rounded-full before:bg-primary">
                            <p class="text-xs font-semibold text-muted-foreground"><time datetime="{{ $change['at'] }}">{{ $date($change['at']) }}</time></p>
                            <p class="mt-0.5 text-sm"><b>{{ $change['field'] }}:</b> <s class="text-muted-foreground">{{ $change['old'] }}</s> → <b class="text-primary">{{ $change['new'] }}</b></p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- The circular itself --}}
        @if ($circular)
            <section class="mt-6">
                <h2 class="{{ $sectionTitle }}">{!! $icon('document', 'size-5 text-primary') !!} Official circular <span class="bn font-semibold text-muted-foreground" lang="bn">(মূল বিজ্ঞপ্তি)</span></h2>
                @if ($circular['image'])
                    <a href="{{ $circular['url'] }}" target="_blank" rel="noopener" class="mt-3 block overflow-hidden rounded-2xl border"><img src="{{ $circular['url'] }}" alt="{{ $notice['heading'] ?? $notice['title'] }} – অফিসিয়াল নিয়োগ বিজ্ঞপ্তি" loading="lazy" decoding="async" class="w-full"></a>
                @else
                    <a href="{{ $circular['url'] }}" target="_blank" rel="noopener" class="{{ $button }} mt-3 w-full border bg-card sm:w-auto">{!! $icon('document') !!} Download the circular (PDF)</a>
                @endif
            </section>
        @endif

        {{-- Official source --}}
        @if ($notice['official'] || $sourceUrl)
            <section class="mt-6 rounded-2xl border border-success/30 bg-success/5 p-4 md:p-5">
                <h2 class="flex items-center gap-2 font-bold text-success-ink">{!! $icon('shield', 'size-6') !!} Official source <span class="bn font-semibold" lang="bn">(অফিসিয়াল সূত্র)</span></h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    @if ($notice['verifiedAt'])
                        Checked with the official circular on {{ $date($notice['verifiedAt']) }}.
                    @endif
                    Always confirm on the official website before applying. <span class="bn" lang="bn">আবেদনের আগে অফিসিয়াল ওয়েবসাইটে মিলিয়ে নিন।</span>
                </p>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    @if ($sourceUrl)
                        <a href="{{ $sourceUrl }}" target="_blank" rel="noopener" class="{{ $button }} bg-success text-white hover:bg-success/90">{!! $icon('external') !!} Read the circular at the official source</a>
                    @endif
                    @if ($notice['official'])
                        <a href="{{ $notice['official']['url'] }}" target="_blank" rel="noopener" class="{{ $button }} border border-success/40 bg-card text-success-ink">{!! $icon('globe') !!} <span class="truncate">{{ $notice['official']['name'] }} website: {{ $officialHost }}</span></a>
                    @endif
                </div>
            </section>
        @endif

        {{-- Study links --}}
        <section class="mt-6">
            <h2 class="{{ $sectionTitle }}">{!! $icon('academic', 'size-5 text-primary') !!} Prepare for this exam <span class="bn font-semibold text-muted-foreground" lang="bn">(প্রস্তুতি নিন)</span></h2>
            <ul class="mt-3 grid gap-2 sm:grid-cols-3">
                @foreach ($study as $link)
                    <li><a href="{{ $link['path'] }}" class="card lift flex items-center justify-between gap-2 p-3.5 text-sm font-semibold text-primary"><span>{{ $link['label'] }}<span class="bn block text-xs font-medium text-muted-foreground" lang="bn">{{ $link['label_bn'] }}</span></span><span aria-hidden="true">›</span></a></li>
                @endforeach
            </ul>
        </section>

        {{-- Guides on the blog written for this kind of notice (only published ones). --}}
        @if ($guides)
            <section class="mt-6">
                <h2 class="{{ $sectionTitle }}">{!! $icon('document', 'size-5 text-primary') !!} Guides <span class="bn font-semibold text-muted-foreground" lang="bn">(প্রস্তুতির গাইড)</span></h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($guides as $guide)
                        <li><a href="{{ $guide['url'] }}" class="card lift flex items-center justify-between gap-2 p-3.5 font-semibold text-primary"><span class="bn" lang="bn">{{ $guide['title'] }}</span><span aria-hidden="true">›</span></a></li>
                    @endforeach
                </ul>
            </section>
        @endif

        @include('seo.partials.share', ['path' => "/notices/{$notice['slug']}", 'title' => $notice['heading'] ?? $notice['title']])
        <p class="mt-4 text-xs leading-relaxed text-muted-foreground">Summary written by the bd3schools team from the official circular. Apply only through the official portal. bd3schools is not affiliated with any government office. <span class="bn" lang="bn">শুধু অফিসিয়াল পোর্টালেই আবেদন করুন।</span> <a href="/contact" class="underline">Report a mistake</a></p>
    </article>

    {{-- Phones: the two things people come for, always at hand at the bottom of the screen. --}}
    @php
        $barApply = $notice['applyUrl'] && $isOpen ? $notice['applyUrl'] : null;
        $barSource = $circular['url'] ?? $sourceUrl ?? ($notice['official']['url'] ?? null);
    @endphp
    @if ($barApply || $barSource)
        <div class="fixed inset-x-0 bottom-0 z-40 border-t bg-card/95 px-3 pt-2.5 pb-[max(0.625rem,env(safe-area-inset-bottom))] shadow-[0_-4px_16px_rgb(0_0_0/0.06)] backdrop-blur sm:hidden">
            @if ($countdown)
                <p @class(['mb-1.5 text-center text-xs font-semibold', 'text-destructive-ink' => $daysLeft <= 3, 'text-muted-foreground' => $daysLeft > 3])>{{ $countdown[0] }} · <span class="bn" lang="bn">{{ $countdown[1] }}</span></p>
            @endif
            <div class="flex gap-2">
                @if ($barSource)
                    <a href="{{ $barSource }}" target="_blank" rel="noopener" class="inline-flex h-12 flex-1 items-center justify-center gap-1.5 rounded-xl border bg-card text-sm font-semibold">@if ($circular || $sourceIsFile){!! $icon('document', 'size-4') !!} Circular @else{!! $icon('shield', 'size-4') !!} Official source @endif</a>
                @endif
                @if ($barApply)
                    <a href="{{ $barApply }}" target="_blank" rel="noopener nofollow" class="inline-flex h-12 flex-[1.4] items-center justify-center gap-1.5 rounded-xl bg-primary text-sm font-semibold text-primary-foreground">{!! $icon('external', 'size-4') !!} Apply now</a>
                @endif
            </div>
        </div>
    @endif

    @if ($related->isNotEmpty())
        <h2 class="mt-8 mb-3 font-bold">Related notices <span class="bn text-muted-foreground" lang="bn">(সংশ্লিষ্ট নোটিশ)</span></h2>
        <ul class="space-y-3">@foreach ($related as $notice)@include('seo.partials.notice-card')@endforeach</ul>
    @endif
</div>
