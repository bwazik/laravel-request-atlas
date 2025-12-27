@extends('atlas::layouts.master')

@section('title', __('atlas::atlas.request_traces'))

@section('page_title', __('atlas::atlas.request_traces'))

@section('header_right')
    <form action="{{ route('atlas.index') }}" method="GET" class="relative">
        <input type="text" name="search" placeholder="{{ __('atlas::atlas.search_uri') }}" value="{{ $search }}"
               class="bg-slate-100 dark:bg-slate-800 border-none rounded-lg px-4 py-2 text-sm w-48 sm:w-64 focus:ring-2 focus:ring-blue-500 transition text-slate-900 dark:text-slate-100">
        @if($search)
            <a href="{{ route('atlas.index') }}" class="absolute {{ app()->getLocale() === 'ar' ? 'left-3' : 'right-3' }} top-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </a>
        @endif
    </form>
    
    <button @click="compare()" x-show="selectedTraces.length === 2" x-cloak
            class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-bold shadow-lg hover:bg-blue-700 transition flex items-center gap-2">
        {{ __('atlas::atlas.compare_traces') }}
        <span class="bg-blue-500 text-[10px] px-1.5 py-0.5 rounded" x-text="selectedTraces.length"></span>
    </button>

    @if(count($traces) > 0)
        <form action="{{ route('atlas.clear') }}" method="POST" onsubmit="return confirm('{{ __('atlas::atlas.clear_confirm') }}')">
            @csrf
            @method('DELETE')
            <button type="submit" class="p-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-400 hover:text-red-600 hover:border-red-100 dark:hover:border-red-900/30 rounded-lg transition" title="{{ __('atlas::atlas.clear_all') }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </button>
        </form>
    @endif
@endsection

@section('content')
<div x-data="{ 
    loading: false,
    nextCursor: '{{ $nextCursor }}',
    hasMore: {{ count($traces) >= 10 ? 'true' : 'false' }},
    async loadMore() {
        if (this.loading || !this.nextCursor) return;
        this.loading = true;
        
        try {
            const response = await fetch(`{{ route('atlas.index') }}?cursor=${this.nextCursor}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            
            document.getElementById('trace-table-body').insertAdjacentHTML('beforeend', data.html);
            this.nextCursor = data.next_cursor;
            this.hasMore = data.has_more;
        } catch (e) {
            console.error('Failed to load more traces', e);
        } finally {
            this.loading = false;
        }
    }
}">
    <div class="bg-white dark:bg-slate-900 rounded-xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[800px]">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800">
                        <th class="w-10 px-6 py-4"></th>
                        <th class="px-6 py-4 text-[10px] uppercase font-bold text-slate-400 tracking-widest">{{ __('atlas::atlas.status') }}</th>
                        <th class="px-6 py-4 text-[10px] uppercase font-bold text-slate-400 tracking-widest">{{ __('atlas::atlas.method') }}</th>
                        <th class="px-6 py-4 text-[10px] uppercase font-bold text-slate-400 tracking-widest">{{ __('atlas::atlas.uri') }}</th>
                        <th class="px-6 py-4 text-[10px] uppercase font-bold text-slate-400 tracking-widest {{ app()->getLocale() === 'ar' ? 'text-left' : 'text-right' }}">{{ __('atlas::atlas.duration') }}</th>
                        <th class="px-6 py-4 text-[10px] uppercase font-bold text-slate-400 tracking-widest {{ app()->getLocale() === 'ar' ? 'text-left' : 'text-right' }}">{{ __('atlas::atlas.time') }}</th>
                        <th class="px-6 py-4 text-[10px] uppercase font-bold text-slate-400 tracking-widest"></th>
                    </tr>
                </thead>
                <tbody id="trace-table-body" class="divide-y divide-slate-100 dark:divide-slate-800">
                    @include('atlas::partials.trace_rows', ['traces' => $traces])
                </tbody>
            </table>
        </div>

        @if (count($traces) === 0)
            <div class="p-12 text-center">
                <p class="text-slate-400 dark:text-slate-500">{{ __('atlas::atlas.no_traces') }}</p>
            </div>
        @else
            <div x-show="hasMore" class="p-6 border-t border-slate-50 dark:border-slate-800 flex justify-center">
                <button @click="loadMore()" 
                        :disabled="loading"
                        class="px-6 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-400 text-xs font-bold rounded-lg transition disabled:opacity-50 flex items-center gap-2">
                    <span x-show="!loading">LOAD MORE REQUESTS</span>
                    <span x-show="loading" class="flex items-center gap-2">
                        <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        LOADING...
                    </span>
                </button>
            </div>
        @endif
    </div>
</div>
@endsection