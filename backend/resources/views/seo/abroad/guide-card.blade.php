<a href="{{ $guide['url'] }}" class="group flex flex-col overflow-hidden rounded-[5px] border border-slate-200 bg-white transition duration-300 hover:-translate-y-1 hover:shadow-xl" lang="en">
    <span class="block aspect-[8/5] overflow-hidden"><img src="{{ $guide['card'] }}" alt="" width="640" height="400" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105"></span>
    <span class="flex flex-1 flex-col p-5">
        <span class="text-sm font-bold text-abroad-blue">{{ $guide['topic'] }}</span>
        <span class="mt-1.5 text-lg leading-snug font-bold">{{ $guide['title'] }}</span>
        <span class="mt-2 line-clamp-2 text-[15px] leading-relaxed text-slate-600">{{ $guide['description'] }}</span>
        <span class="mt-auto pt-4 text-sm text-slate-500">{{ $guide['minutes'] }} min read</span>
    </span>
</a>
