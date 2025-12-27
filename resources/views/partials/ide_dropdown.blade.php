@php
    $links = \RequestAtlas\Support\IDESupport::getAvailableLinks($path);
@endphp

<div x-data="{ open: false }" class="relative inline-block" @click.away="open = false" :class="{ 'z-[110]': open }">
    <button @click.stop="open = !open" 
            class="p-1.5 rounded-lg bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-blue-500 transition shrink-0" 
            title="Open in IDE...">
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
            <path d="M23.15 2.587L18.21.21a1.494 1.494 0 0 0-1.705.29l-9.46 6.03-4.12-3.1a.599.599 0 0 0-.868.058L.32 5.056a.599.599 0 0 0 .058.868l3.416 2.57L.378 11.06a.6.6 0 0 0-.058.868l1.448 1.568a.6.6 0 0 0 .868.058l4.12-3.1 9.46 6.03a1.494 1.494 0 0 0 1.705.29l4.94-2.377A1.5 1.5 0 0 0 24 13.06V4.94a1.5 1.5 0 0 0-.85-1.353zm-16.11 9.42l-3.416-2.57 3.416-2.57v5.14zM18 4.523v14.954L10.03 12 18 4.523z"/>
        </svg>
    </button>

    <div x-show="open" 
         x-cloak 
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         @click.stop
         class="absolute z-[100] mt-2 {{ app()->getLocale() === 'ar' ? 'left-0' : 'right-0' }} w-40 rounded-xl bg-white dark:bg-slate-900 shadow-2xl border border-slate-200 dark:border-slate-800 py-2">
        <div class="px-3 py-1.5 text-[9px] font-bold text-slate-400 uppercase tracking-widest border-b border-slate-50 dark:border-slate-800 mb-1">
            Open with...
        </div>
        @foreach($links as $link)
            <a href="{{ $link['href'] }}" 
               @click="open = false"
               class="flex items-center gap-2 px-3 py-2 text-xs text-slate-600 dark:text-slate-300 hover:bg-blue-50 dark:hover:bg-blue-900/30 hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                <span class="font-medium">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>
