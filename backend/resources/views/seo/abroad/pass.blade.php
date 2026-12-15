{{-- A country as a boarding pass: photo, flag, then the facts below the tear line. --}}
<a href="{{ $country['url'] }}" class="group flex flex-col overflow-hidden rounded-[5px] border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
    <span class="relative block aspect-[8/5] overflow-hidden">
        <img src="/images/abroad/{{ $country['slug'] }}-card.webp" alt="{{ $country['photo'][0] }}" width="640" height="400" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105">
        <span class="absolute inset-x-0 bottom-0 flex items-center gap-2.5 bg-gradient-to-t from-abroad-ink/90 to-transparent px-4 pt-10 pb-3 text-lg font-extrabold text-white"><img src="/images/abroad/flags/{{ $country['slug'] }}.svg" alt="" width="30" height="20" loading="lazy" class="h-5 w-[30px] rounded-[2px] object-cover">{{ $country['name'] }}</span>
    </span>
    <span class="block flex-1 px-4 pt-4 pb-3 text-sm leading-relaxed text-slate-600">{{ $country['tagline'] }}</span>
    <span class="relative mx-4 block border-t-2 border-dashed border-slate-200 before:absolute before:-top-2 before:-left-6 before:size-4 before:rounded-full before:border before:border-slate-200 before:bg-white after:absolute after:-top-2 after:-right-6 after:size-4 after:rounded-full after:border after:border-slate-200 after:bg-white"></span>
    <span class="block space-y-2 px-4 pt-3.5 pb-4 text-[13px]">
        <span class="flex justify-between gap-3"><span class="text-slate-500">{{ $t('Visa fee') }}</span><span class="text-right font-bold">{{ $country['quick']['fee'] }}</span></span>
        <span class="flex justify-between gap-3"><span class="text-slate-500">{{ $t('Work') }}</span><span class="text-right font-bold">{{ $country['quick']['work'] }}</span></span>
    </span>
</a>
