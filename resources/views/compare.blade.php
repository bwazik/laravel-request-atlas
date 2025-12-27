@extends('atlas::layouts.master')

@section('title', __('atlas::atlas.compare_traces'))

@section('page_title', __('atlas::atlas.trace_comparison'))
@section('page_title_class', 'text-slate-400')

@section('header_left')
    <a href="{{ route('atlas.index') }}"
        class="p-2 hover:bg-slate-100 rounded-lg transition text-slate-400 hover:text-slate-600">
        <svg class="w-5 h-5 transform {{ app()->getLocale() === 'ar' ? 'rotate-180' : '' }}" fill="none"
            stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
    </a>
@endsection

@section('main_class', 'flex-1 p-8 max-w-[1600px] mx-auto w-full')

@section('content')
    <!-- Comparison Header -->
    <div class="mb-10 bg-white dark:bg-slate-900 p-8 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div class="flex flex-col md:flex-row items-center justify-between gap-8">
            <div class="flex-1 w-full">
                <div class="flex justify-between mb-2">
                    <span
                        class="text-xs font-bold text-slate-400 uppercase tracking-widest">{{ __('atlas::atlas.performance_gap') }}</span>
                    <span class="text-xs font-mono text-slate-500">
                        @if ($base['trace']->duration > $compare['trace']->duration)
                            <span class="text-green-500 font-bold">↓
                                {{ number_format($base['trace']->duration - $compare['trace']->duration, 2) }}ms
                                faster</span>
                        @else
                            <span class="text-red-500 font-bold">↑
                                {{ number_format($compare['trace']->duration - $base['trace']->duration, 2) }}ms
                                slower</span>
                        @endif
                    </span>
                </div>
                <div class="h-4 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden flex">
                    @php
                        $total = $base['trace']->duration + $compare['trace']->duration;
                        $baseP = ($base['trace']->duration / $total) * 100;
                        $compareP = ($compare['trace']->duration / $total) * 100;
                    @endphp
                    <div class="h-full bg-blue-500 transition-all duration-1000" style="width: {{ $baseP }}%"
                        title="Base: {{ number_format($base['trace']->duration, 2) }}ms"></div>
                    <div class="h-full bg-indigo-500 transition-all duration-1000 border-l border-white dark:border-slate-900"
                        style="width: {{ $compareP }}%"
                        title="Comparison: {{ number_format($compare['trace']->duration, 2) }}ms"></div>
                </div>
                <div class="flex justify-between mt-2 text-[10px] font-bold uppercase tracking-tighter">
                    <span class="text-blue-500">{{ __('atlas::atlas.base_trace') }}</span>
                    <span class="text-indigo-500">{{ __('atlas::atlas.comparison_trace') }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        @foreach (['Base' => $base, 'Comparison' => $compare] as $type => $data)
            <div class="space-y-6">
                <div
                    class="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <span
                            class="text-[10px] uppercase font-black px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                            {{ $type === 'Base' ? __('atlas::atlas.base_trace') : __('atlas::atlas.comparison_trace') }}
                        </span>
                        <span class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ $data['trace']->id }}</span>
                    </div>
                    <h2 class="text-xl font-bold mb-1 dark:text-slate-100">{{ $data['trace']->method }}
                        {{ $data['trace']->uri }}</h2>
                    <div class="flex gap-4 text-sm font-mono">
                        <span
                            class="{{ $data['trace']->status >= 400 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }} font-bold">{{ $data['trace']->status }}</span>
                        <span class="text-slate-400">|</span>
                        <span
                            class="font-bold dark:text-slate-300">{{ number_format($data['trace']->duration, 2) }}{{ __('atlas::atlas.ms') }}</span>
                    </div>
                </div>

                <!-- Categorical Performance Breakdown -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    @foreach (['database', 'cache', 'view', 'event', 'http_client'] as $category)
                        @php $stat = $data['stats'][$category] ?? ['count' => 0, 'duration' => 0]; @endphp
                        @if ($stat['count'] > 0)
                            <div
                                class="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col items-center text-center">
                                <div
                                    class="w-8 h-8 rounded-lg flex items-center justify-center mb-2
                                {{ $category === 'database' ? 'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400' : '' }}
                                {{ $category === 'cache' ? 'bg-cyan-100 text-cyan-600 dark:bg-cyan-900/30 dark:text-cyan-400' : '' }}
                                {{ $category === 'view' ? 'bg-violet-100 text-violet-600 dark:bg-violet-900/30 dark:text-violet-400' : '' }}
                                {{ $category === 'event' ? 'bg-pink-100 text-pink-600 dark:bg-pink-900/30 dark:text-pink-400' : '' }}
                                {{ $category === 'http_client' ? 'bg-teal-100 text-teal-600 dark:bg-teal-900/30 dark:text-teal-400' : '' }}">
                                    @if ($category === 'database')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                                        </svg>
                                    @elseif($category === 'cache')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                                        </svg>
                                    @elseif($category === 'view')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    @elseif($category === 'event')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />
                                        </svg>
                                    @elseif($category === 'http_client')
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9-3-9m-9 9a9 9 0 019-9" />
                                        </svg>
                                    @endif
                                </div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">
                                    {{ str_replace('_', ' ', $category) }}
                                    @if ($category === 'database' && ($data['stats']['has_n_plus_one'] ?? false))
                                        <span class="text-red-500 font-black ml-1">N+1</span>
                                    @endif
                                </div>
                                <div class="text-lg font-black dark:text-slate-100">{{ $stat['count'] }}</div>
                                <div class="text-[10px] font-mono text-slate-400">
                                    @if ($stat['duration'] < 0.01)
                                        <span title="{{ $stat['duration'] }}ms">&lt; 0.01ms</span>
                                    @else
                                        {{ number_format($stat['duration'], 1) }}ms
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <!-- Tree Summary -->
                <div
                    class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div
                        class="p-4 bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 text-[10px] uppercase font-bold text-slate-400 tracking-widest">
                        {{ __('atlas::atlas.execution_summary') }}</div>
                    <div class="p-4 space-y-2 max-h-[400px] overflow-y-auto">
                        @foreach ($data['roots'] as $root)
                            @include('atlas::partials.node_compact', [
                                'node' => $root,
                                'children' => $data['children'],
                            ])
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    @endsection
