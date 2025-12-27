@extends('atlas::layouts.master')

@section('title', __('atlas::atlas.glossary'))

@section('page_title', __('atlas::atlas.glossary'))

@section('header_left')
    <a href="{{ route('atlas.index') }}" class="p-2 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
        <svg class="w-5 h-5 transform {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
    </a>
@endsection

@section('header_right')
    <div class="relative group">
        <input type="text" x-model="$store.atlas.search" placeholder="{{ __('atlas::atlas.search_glossary') }}"
               class="bg-slate-100 dark:bg-slate-800 border-none rounded-lg px-4 py-2 pl-10 text-sm w-48 sm:w-64 focus:ring-2 focus:ring-blue-500 transition text-slate-900 dark:text-slate-100">
        <div class="absolute left-3 top-2.5 text-slate-400 group-focus-within:text-blue-500 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
    </div>
@endsection

@section('content')
<div x-data="{ 
    terms: @js(__('atlas::atlas.terms')),
    filteredTerms() {
        const s = $store.atlas.search.toLowerCase();
        if (!s) return this.terms;
        return Object.fromEntries(
            Object.entries(this.terms).filter(([key, data]) => 
                data.term.toLowerCase().includes(s) || 
                data.def.toLowerCase().includes(s)
            )
        );
    }
}">
    <div class="max-w-4xl mx-auto space-y-8">
        <div class="text-center">
            <p class="text-slate-500 dark:text-slate-400">{{ __('atlas::atlas.glossary_desc') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <template x-for="(data, key) in filteredTerms()" :key="key">
                <div class="bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm hover:shadow-md hover:border-blue-200 dark:hover:border-blue-900/50 transition group">
                    <div class="flex items-start justify-between mb-3">
                        <h3 class="font-bold text-lg text-slate-800 dark:text-slate-100 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition" x-text="data.term"></h3>
                        <span class="text-[10px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 px-2 py-0.5 rounded-full uppercase" x-text="key"></span>
                    </div>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed" x-text="data.def"></p>
                </div>
            </template>
        </div>

        <div x-show="Object.keys(filteredTerms()).length === 0" class="text-center py-12 text-slate-400 dark:text-slate-600 italic">
            No terms found matching your search.
        </div>
    </div>
</div>
@endsection
