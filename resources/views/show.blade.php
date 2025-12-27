@extends('atlas::layouts.master')

@section('title', $trace->method . ' ' . $trace->uri)

@section('main_class', 'max-w-2xl mx-auto px-6 py-12 space-y-8')

@section('header_left')
    <a href="{{ route('atlas.index') }}"
        class="group p-2 -{{ app()->getLocale() === 'ar' ? 'mr' : 'ml' }}-2 rounded-lg hover:bg-slate-100 transition text-slate-400 hover:text-slate-600">
        <svg class="w-5 h-5 transform group-hover:{{ app()->getLocale() === 'ar' ? 'translate-x-1' : '-translate-x-1' }} transition"
            fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="{{ app()->getLocale() === 'ar' ? 'M14 5l7 7m0 0l-7 7m7-7H3' : 'M10 19l-7-7m0 0l7-7m-7 7h18' }}" />
        </svg>
    </a>
    <div>
        <div class="text-[10px] font-bold text-slate-400 tracking-widest uppercase">{{ __('atlas::atlas.request_story') }}
        </div>
        <div class="font-bold text-slate-700 dark:text-slate-300 text-lg sm:text-xl truncate max-w-md">{{ $trace->uri }}
        </div>
    </div>
@endsection

@section('header_right')
    <div class="flex items-center gap-3">
        <span
            class="px-3 py-1 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 rounded-md text-xs font-bold font-mono">{{ $trace->method }}</span>
        <span
            class="px-3 py-1 rounded-md text-xs font-bold {{ $trace->status >= 400 ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
            {{ $trace->status }}
        </span>
    </div>
@endsection

@section('content')
    <div x-data="{
        viewMode: 'story',
        replaying: false,
        activeStep: null,
        autoStarted: false,
        async startReplay() {
            if (this.replaying) return;
            this.replaying = true;
            this.viewMode = 'lifecycle';
            const steps = {{ count($lifecycle) }};
            for (let i = 0; i < steps; i++) {
                if (!this.replaying) break;
                this.activeStep = i;
                this.scrollToStep(i);
                await new Promise(r => setTimeout(r, 1500));
            }
            this.replaying = false;
        },
        scrollToStep(i) {
            const el = document.getElementById('lifecycle-step-' + i);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },
        nextStep() {
            this.replaying = false;
            if (this.activeStep === null) this.activeStep = 0;
            else if (this.activeStep < {{ count($lifecycle) - 1 }}) this.activeStep++;
            this.scrollToStep(this.activeStep);
        },
        prevStep() {
            this.replaying = false;
            if (this.activeStep > 0) this.activeStep--;
            this.scrollToStep(this.activeStep);
        }
    }">
        <!-- Replay & Step Controls (Sticky) -->
        <div class="sticky top-24 z-40 flex flex-col items-center gap-4 mb-10 pointer-events-none">
            <div
                class="flex items-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-full shadow-lg p-1 pointer-events-auto">
                <!-- Previous -->
                <button @click="prevStep()"
                    class="p-2 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-full text-slate-400 hover:text-blue-600 transition"
                    title="Previous Step">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <!-- Auto Play / Stop -->
                <button @click="replaying ? (replaying = false) : startReplay()"
                    class="px-4 py-1.5 rounded-full font-bold text-[10px] transition flex items-center gap-2 mx-2"
                    :class="replaying ? 'bg-red-50 text-red-600' : 'bg-blue-600 text-white shadow-md hover:bg-blue-700'">
                    <template x-if="!replaying">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v6a1 1 0 001.555.832l4-3a1 1 0 000-1.664l-4-3z" />
                            </svg>
                            AUTO PLAY
                        </span>
                    </template>
                    <template x-if="replaying">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            STOP
                        </span>
                    </template>
                </button>

                <!-- Next -->
                <button @click="nextStep()"
                    class="p-2 hover:bg-slate-50 dark:hover:bg-slate-800 rounded-full text-slate-400 hover:text-blue-600 transition"
                    title="Next Step">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>

            <div x-show="activeStep !== null"
                class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-sm px-3 py-1 rounded-full border border-slate-200 dark:border-slate-800 text-[10px] font-bold text-slate-400 uppercase tracking-widest pointer-events-auto shadow-sm">
                Step <span x-text="activeStep + 1"></span> of {{ count($lifecycle) }}
            </div>
        </div>

        <!-- View Toggle -->
        <div class="flex justify-center mb-10">
            <div class="bg-slate-100 dark:bg-slate-800 p-1 rounded-lg flex items-center font-bold text-xs">
                <button @click="viewMode = 'story'; replaying = false; activeStep = null;"
                    class="px-4 py-2 rounded-md transition"
                    :class="viewMode === 'story' ? 'bg-white dark:bg-slate-700 shadow text-blue-600 dark:text-blue-400' :
                        'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'">
                    {{ __('atlas::atlas.story_view') }}
                </button>
                <button @click="viewMode = 'lifecycle'"
                    class="px-4 py-2 rounded-md transition"
                    :class="viewMode === 'lifecycle' ? 'bg-white dark:bg-slate-700 shadow text-blue-600 dark:text-blue-400' :
                        'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200'">
                    {{ __('atlas::atlas.lifecycle_view') }}
                </button>
            </div>
        </div>

        <!-- STORY VIEW -->
        <div x-show="viewMode === 'story'" class="space-y-8">
            <!-- Step 1: Incoming Request -->
            <div class="relative hover:z-30">
                <div
                    class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 flex items-center gap-6 relative group hover:shadow-md transition cursor-default">
                                        <div class="bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-xl p-4 flex-shrink-0">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-4">
                                                <h3 class="font-bold text-slate-900 dark:text-slate-100 text-lg">{{ __('atlas::atlas.incoming_request') }}</h3>
                                                @include('atlas::partials.ide_dropdown', ['path' => base_path('public/index.php')])
                                            </div>
                                            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">
                                                {{ __('atlas::atlas.user_visited') }} <span
                                                    class="font-mono bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-slate-700 dark:text-slate-300">{{ $trace->uri }}</span>
                                            </p>
                                        </div>
                    <div
                        class="absolute {{ app()->getLocale() === 'ar' ? 'left-0' : 'right-0' }} top-0 h-full w-1 bg-blue-500 rounded-{{ app()->getLocale() === 'ar' ? 'l' : 'r' }}-2xl opacity-0 group-hover:opacity-100 transition">
                    </div>
                </div>
            </div>

            <!-- Arrow -->
            <div class="flex justify-center -my-2">
                <div class="text-slate-300 dark:text-slate-700">
                    <svg class="w-6 h-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                </div>
            </div>

            <!-- Step 2: Controller -->
            <div class="relative hover:z-30">
                <div
                    class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 flex items-center gap-6 group hover:shadow-md transition">
                    <div
                        class="bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-xl p-4 flex-shrink-0">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />
                        </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="font-bold text-slate-900 dark:text-slate-100 text-lg">
                                {{ __('atlas::atlas.app_logic') }}</h3>
                            @if ($flow['controller'] && isset($flow['controller']->payload['file_path']))
                                @include('atlas::partials.ide_dropdown', ['path' => $flow['controller']->payload['file_path']])
                            @endif
                        </div>
                        @if ($flow['controller'])
                            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">{{ __('atlas::atlas.handled_by') }}
                                <span
                                    class="font-mono bg-purple-50 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300 px-1.5 py-0.5 rounded font-bold break-all">{{ $flow['controller']->label }}</span>
                            </p>
                            <p class="text-slate-400 dark:text-slate-500 text-xs mt-1">{{ __('atlas::atlas.took') }}
                                {{ number_format($flow['controller']->duration, 2) }}{{ __('atlas::atlas.ms') }}</p>
                        @else
                            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1 italic">
                                {{ __('atlas::atlas.no_controller') }}</p>
                        @endif
                    </div>
                    <div
                        class="absolute {{ app()->getLocale() === 'ar' ? 'left-0' : 'right-0' }} top-0 h-full w-1 bg-purple-500 rounded-{{ app()->getLocale() === 'ar' ? 'l' : 'r' }}-2xl opacity-0 group-hover:opacity-100 transition">
                    </div>
                </div>
            </div>

            <!-- Arrow -->
            <div class="flex justify-center -my-2">
                <div class="text-slate-300 dark:text-slate-700">
                    <svg class="w-6 h-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                </div>
            </div>

            <!-- Step 3: Database -->
            @if ($flow['stats']['queries'] > 0)
                <div class="relative hover:z-30" x-data="{ expanded: false }">
                    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 transition-all duration-300"
                        :class="expanded ? 'ring-2 ring-amber-100 dark:ring-amber-900/30 shadow-md' : 'hover:shadow-md'">
                        <div class="p-6 flex items-center gap-6 cursor-pointer" @click="expanded = !expanded">
                            <div
                                class="bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-xl p-4 flex-shrink-0">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                                </svg>
                            </div>
                                                        <div class="flex-1">
                                                            <div class="flex items-center gap-2">
                                                                <h3 class="font-bold text-slate-900 dark:text-slate-100 text-lg">{{ __('atlas::atlas.database_queries') }}</h3>
                                                                @if($flow['stats']['has_n_plus_one'])
                                                                    <span class="bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 text-[10px] font-black px-2 py-0.5 rounded-full animate-pulse">N+1 ALERT</span>
                                                                @endif
                                                            </div>
                                                            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">
                                                                {{ __('atlas::atlas.ran') }} <strong>{{ $flow['stats']['queries'] }}</strong> {{ __('atlas::atlas.queries_total') }}
                                                                ({{ number_format($flow['stats']['query_time'], 2) }}{{ __('atlas::atlas.ms') }})
                                                            </p>
                                                        </div>
                            <div class="text-slate-400 dark:text-slate-600">
                                <svg class="w-6 h-6 transform transition-transform duration-300"
                                    :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- Database Details -->
                        <div x-show="expanded" x-cloak
                            class="bg-amber-50/30 dark:bg-slate-950 border-t border-slate-100 dark:border-slate-800 p-6 space-y-4">
                            @forelse($flow['queries'] as $table => $data)
                                <div class="bg-white dark:bg-slate-900 border border-amber-100 dark:border-amber-900/30 rounded-lg p-4"
                                    x-data="{ tableExpanded: false }">
                                    <div class="flex items-center justify-between cursor-pointer"
                                        @click="tableExpanded = !tableExpanded">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 px-2 py-1 rounded text-xs font-bold uppercase tracking-wider">{{ $table }}</span>
                                            <span
                                                class="text-slate-600 dark:text-slate-400 font-medium text-sm">{{ $data['count'] }}
                                                {{ __('atlas::atlas.queries') }}</span>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="font-mono text-xs text-slate-400 dark:text-slate-500">{{ number_format($data['duration'], 2) }}{{ __('atlas::atlas.ms') }}</span>
                                            <svg class="w-4 h-4 text-slate-300 dark:text-slate-700 transform transition-transform"
                                                :class="tableExpanded ? 'rotate-180' : ''" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </div>
                                    </div>

                                                                        <div x-show="tableExpanded" class="mt-3 pt-3 border-t border-slate-50 dark:border-slate-800 space-y-2">

                                                                            @foreach ($data['items'] as $item)

                                                                                <div

                                                                                    class="text-xs font-mono text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-slate-950 p-2 rounded break-all border border-slate-100 dark:border-slate-800 relative group">

                                                                                    {{ $item->label }}

                                                                                    @if(isset($item->is_n_plus_one) && $item->is_n_plus_one)

                                                                                        <span class="absolute top-1 right-1 bg-red-500 text-white text-[8px] font-black px-1.5 py-0.5 rounded opacity-50 group-hover:opacity-100 transition">N+1 (x{{ $item->n_plus_one_count }})</span>

                                                                                    @endif

                                                                                </div>

                                                                            @endforeach

                                                                        </div>
                                </div>
                            @empty
                                <div class="text-center py-4 text-slate-400 italic text-sm">
                                    {{ __('atlas::atlas.no_queries') }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Arrow -->
                <div class="flex justify-center -my-2">
                    <div class="text-slate-300 dark:text-slate-700">
                        <svg class="w-6 h-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </div>
                </div>
            @endif

            <!-- Step 4: Views -->
            @php
                $renderedViews = array_filter($lifecycle, fn($step) => $step['icon'] === 'eye');
                $viewStep = reset($renderedViews);
            @endphp

            @if ($viewStep)
                <div class="relative hover:z-30" x-data="{ expanded: false }">
                    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 transition-all duration-300"
                        :class="expanded ? 'ring-2 ring-violet-100 dark:ring-violet-900/30 shadow-md' : 'hover:shadow-md'">
                        <div class="p-6 flex items-center gap-6 cursor-pointer" @click="expanded = !expanded">
                            <div
                                class="bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-400 rounded-xl p-4 flex-shrink-0">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center justify-between gap-4">
                                    <h3 class="font-bold text-slate-900 dark:text-slate-100 text-lg">{{ $viewStep['title'] }}</h3>
                                    @if(isset($viewStep['file_path']))
                                        @include('atlas::partials.ide_dropdown', ['path' => $viewStep['file_path']])
                                    @endif
                                </div>
                                <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">
                                    {{ $viewStep['desc'] }}
                                </p>
                            </div>
                            <div class="text-slate-400 dark:text-slate-600">
                                <svg class="w-6 h-6 transform transition-transform duration-300"
                                    :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>

                        <!-- View Details -->
                        <div x-show="expanded" x-cloak
                            class="bg-violet-50/30 dark:bg-slate-950 border-t border-slate-100 dark:border-slate-800 p-6 space-y-4">
                            <div
                                class="bg-white dark:bg-slate-900 border border-violet-100 dark:border-violet-900/30 rounded-lg divide-y divide-slate-50 dark:divide-slate-800 shadow-sm">
                                @foreach ($viewStep['items'] as $item)
                                    <div class="px-4 py-3 flex justify-between items-center text-sm">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span
                                                class="text-slate-700 dark:text-slate-300 font-medium truncate">{{ $item['view'] }}</span>
                                            @if (isset($item['file_path']))
                                                @include('atlas::partials.ide_dropdown', ['path' => $item['file_path']])
                                            @endif
                                        </div>
                                        <span
                                            class="text-xs font-mono text-slate-400 dark:text-slate-500 whitespace-nowrap">{{ number_format($item['duration'], 2) }}{{ __('atlas::atlas.ms') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Arrow -->
                <div class="flex justify-center -my-2">
                    <div class="text-slate-300 dark:text-slate-700">
                        <svg class="w-6 h-6 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </div>
                </div>
            @endif

            <!-- Step 5: Response -->
            <div class="relative hover:z-30">
                <div
                    class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-200 dark:border-slate-800 p-6 flex items-center gap-6 group hover:shadow-md transition cursor-default">
                    <div
                        class="bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-xl p-4 flex-shrink-0">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 dark:text-slate-100 text-lg">
                            {{ __('atlas::atlas.response_sent') }}</h3>
                        <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">
                            {{ __('atlas::atlas.completed_in') }} <span
                                class="font-bold text-slate-700 dark:text-slate-300">{{ number_format($trace->duration, 2) }}{{ __('atlas::atlas.ms') }}</span>
                            {{ __('atlas::atlas.with_status') }} <strong
                                class="{{ $trace->status >= 400 ? 'text-red-600' : 'text-green-600' }}">{{ $trace->status }}</strong>
                        </p>
                    </div>
                    <div
                        class="absolute {{ app()->getLocale() === 'ar' ? 'left-0' : 'right-0' }} top-0 h-full w-1 bg-green-500 rounded-{{ app()->getLocale() === 'ar' ? 'l' : 'r' }}-2xl opacity-0 group-hover:opacity-100 transition">
                    </div>
                </div>
            </div>
        </div>

        <!-- LIFECYCLE VIEW -->
        <div x-show="viewMode === 'lifecycle'" x-cloak class="space-y-0">
            @foreach ($lifecycle as $index => $step)
                <div id="lifecycle-step-{{ $index }}" class="flex gap-6 group transition-all duration-500 hover:z-30"
                    x-data="{ open: false }"
                    :class="{
                        'opacity-20 blur-[1px] grayscale': replaying && activeStep !== {{ $index }},
                        'scale-105 z-30 relative': replaying && activeStep === {{ $index }}
                    }">
                    <div class="flex flex-col items-center">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center bg-{{ $step['color'] }}-100 dark:bg-{{ $step['color'] }}-900/30 text-{{ $step['color'] }}-600 dark:text-{{ $step['color'] }}-400 shadow-sm border-2 border-{{ $step['color'] }}-200 dark:border-{{ $step['color'] }}-800 z-10 transition group-hover:scale-110"
                            :class="{ 'ring-4 ring-{{ $step['color'] }}-400 ring-offset-2 animate-pulse': replaying &&
                                    activeStep === {{ $index }} }">
                            @if ($step['icon'] === 'cube')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                            @elseif($step['icon'] === 'chip')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                </svg>
                            @elseif($step['icon'] === 'filter')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                            @elseif($step['icon'] === 'map')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0121 18.382V7.618a1 1 0 01-1.447-.894L15 7m0 13V7" />
                                </svg>
                            @elseif($step['icon'] === 'code')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                                </svg>
                            @elseif($step['icon'] === 'database')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                                </svg>
                            @elseif($step['icon'] === 'cache')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                                </svg>
                            @elseif($step['icon'] === 'megaphone')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" />
                                </svg>
                            @elseif($step['icon'] === 'paper-airplane')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                </svg>
                            @elseif($step['icon'] === 'stop')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0zM9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                                </svg>
                            @elseif($step['icon'] === 'eye')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            @elseif($step['icon'] === 'globe')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                                </svg>
                            @endif
                        </div>
                        @if (!$loop->last)
                            <div class="w-0.5 bg-slate-200 dark:bg-slate-800 h-full my-1"></div>
                        @endif
                    </div>

                    <div class="flex-1 pb-10">
                        <div
                            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm hover:shadow-md transition">
                            <div class="p-5">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <div
                                            class="text-[10px] uppercase font-bold text-{{ $step['color'] }}-500 dark:text-{{ $step['color'] }}-400 tracking-widest">
                                            {{ $step['phase'] }}
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <h3 class="text-lg font-bold text-slate-800 dark:text-slate-100">
                                                {{ $step['title'] }}</h3>
                                            @if($step['edu_key'] === 'database' && $flow['stats']['has_n_plus_one'])
                                                <span class="bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 text-[9px] font-black px-1.5 py-0.5 rounded-full animate-pulse tracking-tighter">N+1</span>
                                            @endif
                                            @if (isset($step['file_path']))
                                                @include('atlas::partials.ide_dropdown', ['path' => $step['file_path']])
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-[10px] font-mono bg-slate-50 dark:bg-slate-950 text-slate-500 dark:text-slate-400 px-2 py-1 rounded border border-slate-200 dark:border-slate-800 break-all max-w-full"
                                        title="{{ $step['class'] }}">
                                        {{ $step['class'] }}
                                    </div>
                                </div>

                                <div class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed">
                                    {!! nl2br(e($step['desc'])) !!}
                                </div>

                                @if (isset($step['items']) || isset($step['queries']))
                                    <button @click="open = !open"
                                        class="mt-4 flex items-center gap-2 text-xs font-bold text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 transition">
                                        <span
                                            x-text="open ? '{{ __('atlas::atlas.hide_details') }}' : '{{ __('atlas::atlas.show_details') }}'"></span>
                                        <svg class="w-3 h-3 transform transition" :class="open ? 'rotate-180' : ''"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                @endif
                            </div>

                            <!-- Education / Learn More -->
                            @if (isset($step['edu_key']))
                                <div x-data="{ edu: false }" class="border-t border-slate-50 dark:border-slate-800">
                                    <button @click="edu = !edu"
                                        class="w-full px-5 py-2 flex items-center justify-between text-[10px] font-bold text-slate-400 dark:text-slate-500 hover:text-blue-500 hover:bg-slate-50 dark:hover:bg-slate-950 transition">
                                        <div class="flex items-center gap-2">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                            </svg>
                                            {{ __('atlas::atlas.learn_more') }}
                                        </div>
                                        <svg class="w-3 h-3 transform transition" :class="edu ? 'rotate-180' : ''"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>

                                    <div x-show="edu" x-collapse x-cloak
                                        class="px-5 pb-5 bg-blue-50/30 dark:bg-blue-900/10">
                                        <div class="pt-2 space-y-3">
                                            <div>
                                                <h4 class="text-xs font-bold text-blue-700 dark:text-blue-400">
                                                    {{ __('atlas::atlas.edu.' . $step['edu_key'] . '.title') }}</h4>
                                                <p
                                                    class="text-[11px] text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">
                                                    {{ __('atlas::atlas.edu.' . $step['edu_key'] . '.desc') }}</p>
                                            </div>

                                            @if (__('atlas::atlas.edu.' . $step['edu_key'] . '.file') !== 'atlas::atlas.edu.' . $step['edu_key'] . '.file')
                                                <div class="flex items-center gap-2 text-[10px]">
                                                    <span
                                                        class="text-slate-400 dark:text-slate-500 font-bold">{{ __('atlas::atlas.file_path') }}:</span>
                                                    <code
                                                        class="bg-white dark:bg-slate-900 px-1.5 py-0.5 rounded border border-blue-100 dark:border-blue-900/30 text-blue-600 dark:text-blue-400">{{ __('atlas::atlas.edu.' . $step['edu_key'] . '.file') }}</code>
                                                </div>
                                            @endif

                                            <a href="{{ __('atlas::atlas.edu.' . $step['edu_key'] . '.link') }}"
                                                target="_blank"
                                                class="inline-flex items-center gap-1.5 text-[10px] font-bold text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 transition">
                                                {{ __('atlas::atlas.docs_link') }}
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                </svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- Expandable Details -->
                            <div x-show="open" x-collapse x-cloak
                                class="border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/50">
                                <div class="p-5 space-y-4">
                                    @if ($step['edu_key'] === 'middleware')
                                        <div
                                            class="bg-white dark:bg-slate-900 border border-indigo-100 dark:border-indigo-900/30 rounded-xl p-6 shadow-sm">
                                            <h4
                                                class="text-xs font-bold text-indigo-700 dark:text-indigo-400 mb-6 flex items-center gap-2">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                                                </svg>
                                                {{ __('atlas::atlas.the_onion_model') }}
                                            </h4>

                                            <div class="relative flex flex-col items-center">
                                                <!-- Inbound Arrow -->
                                                <div
                                                    class="text-[9px] font-bold text-green-500 uppercase mb-2 flex items-center gap-1">
                                                    {{ __('atlas::atlas.inbound') }}
                                                    <svg class="w-3 h-3 animate-bounce" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                                                    </svg>
                                                </div>

                                                <!-- The Layers -->
                                                <div class="w-full max-w-md space-y-1">
                                                    @foreach ($step['items'] as $index => $item)
                                                        <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-900/30 rounded-lg p-2 text-center transition hover:bg-indigo-100 dark:hover:bg-indigo-900/40 group/layer relative overflow-hidden"
                                                            style="margin-left: {{ $index * 12 }}px; margin-right: {{ $index * 12 }}px;">
                                                            <div
                                                                class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 truncate px-4">
                                                                {{ class_basename($item['label']) }}</div>
                                                            <div
                                                                class="absolute inset-y-0 left-0 w-1 bg-green-400 opacity-50">
                                                            </div>
                                                            <div
                                                                class="absolute inset-y-0 right-0 w-1 bg-blue-400 opacity-50">
                                                            </div>
                                                        </div>
                                                    @endforeach

                                                    <!-- The Core (Controller) -->
                                                    <div class="bg-purple-600 text-white rounded-lg p-3 text-center shadow-lg transform scale-105 z-10"
                                                        style="margin-left: {{ count($step['items']) * 12 }}px; margin-right: {{ count($step['items']) * 12 }}px;">
                                                        <div class="text-[10px] font-bold uppercase tracking-tighter">
                                                            {{ __('atlas::atlas.controller') }}</div>
                                                    </div>

                                                    @foreach (array_reverse($step['items']) as $index => $item)
                                                        <div class="bg-indigo-50/50 dark:bg-indigo-900/10 border border-indigo-50 dark:border-indigo-900/20 rounded-lg p-2 text-center opacity-60"
                                                            style="margin-left: {{ (count($step['items']) - 1 - $index) * 12 }}px; margin-right: {{ (count($step['items']) - 1 - $index) * 12 }}px;">
                                                            <div
                                                                class="text-[9px] font-mono text-indigo-300 dark:text-indigo-500 truncate">
                                                                {{ class_basename($item['label']) }}</div>
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <!-- Outbound Arrow -->
                                                <div
                                                    class="text-[9px] font-bold text-blue-500 uppercase mt-4 flex items-center gap-1">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                                                    </svg>
                                                    {{ __('atlas::atlas.outbound') }}
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if (isset($step['queries']))
                                        @foreach ($step['queries'] as $table => $data)
                                            <div
                                                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden shadow-sm">
                                                <div
                                                    class="bg-slate-50 dark:bg-slate-950 px-4 py-2 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center">
                                                    <span
                                                        class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">{{ $table }}</span>
                                                    <span
                                                        class="text-[10px] font-mono text-slate-400 dark:text-slate-500">{{ $data['count'] }}
                                                        {{ __('atlas::atlas.queries') }} |
                                                        {{ number_format($data['duration'], 2) }}{{ __('atlas::atlas.ms') }}</span>
                                                </div>
                                                <div class="p-0 divide-y divide-slate-100 dark:divide-slate-800">
                                                                                                        @foreach ($data['items'] as $query)
                                                                                                            <div
                                                                                                                class="px-4 py-2 text-[11px] font-mono text-slate-600 dark:text-slate-400 hover:bg-blue-50/30 dark:hover:bg-blue-900/10 transition group/query relative">
                                                                                                                <div class="overflow-x-auto whitespace-pre-wrap break-all pr-12">
                                                                                                                    {{ $query->label }}
                                                                                                                    @if(isset($query->is_n_plus_one) && $query->is_n_plus_one)
                                                                                                                        <span class="inline-flex bg-red-500 text-white text-[7px] font-black px-1 rounded ml-1 leading-3 align-middle uppercase tracking-tighter">N+1 (x{{ $query->n_plus_one_count }})</span>
                                                                                                                    @endif
                                                                                                                </div>
                                                                                                                <div
                                                                                                                    class="absolute {{ app()->getLocale() === 'ar' ? 'left-4' : 'right-4' }} top-2 text-[9px] text-slate-400 dark:text-slate-500 font-bold">
                                                                                                                    {{ number_format($query->duration, 2) }}{{ __('atlas::atlas.ms') }}
                                                                                                                </div>
                                                                                                            </div>
                                                                                                        @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    @elseif(isset($step['items']))
                                        <div
                                            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg divide-y divide-slate-100 dark:divide-slate-800 shadow-sm">
                                            @foreach ($step['items'] as $item)
                                                <div
                                                    class="px-4 py-2 flex justify-between items-center text-[11px] hover:bg-slate-50 dark:hover:bg-slate-950 transition">
                                                                                                            <div
                                                                                                                class="font-medium text-slate-700 dark:text-slate-300 truncate {{ app()->getLocale() === 'ar' ? 'ml-4' : 'mr-4' }} flex items-center gap-2">
                                                                                                                @if (isset($item['label']))
                                                                                                                    {{ $item['label'] }}
                                                                                                                @elseif(isset($item['event']))
                                                                                                                    {{ $item['event'] }}
                                                                                                                    @if (isset($item['count']) && $item['count'] > 1)
                                                                                                                        <span
                                                                                                                            class="text-slate-400 font-bold">(x{{ $item['count'] }})</span>
                                                                                                                    @endif
                                                                                                                    @if (!empty($item['is_framework']))
                                                                                                                        <span
                                                                                                                            class="text-[9px] bg-slate-100 dark:bg-slate-800 text-slate-400 px-1 rounded uppercase font-bold">Framework</span>
                                                                                                                    @endif
                                                                                                                @elseif(isset($item['view']))
                                                                                                                    {{ $item['view'] }}
                                                                                                                    @if (isset($item['file_path']))
                                                                                                                        @include('atlas::partials.ide_dropdown', ['path' => $item['file_path']])
                                                                                                                    @endif
                                                                                                                @elseif(isset($item['url']))                                                            {{ $item['url'] }}
                                                        @elseif(isset($item['key']))
                                                            @if ($item['action'] === 'hit' || $item['action'] === 'miss')
                                                                <span
                                                                    class="{{ app()->getLocale() === 'ar' ? 'ml-1' : 'mr-1' }} {{ $item['hit'] ? 'text-green-600' : 'text-amber-600' }} font-bold uppercase text-[9px]">
                                                                    {{ $item['hit'] ? 'HIT' : 'MISS' }}
                                                                </span>
                                                            @else
                                                                <span
                                                                    class="text-slate-400 {{ app()->getLocale() === 'ar' ? 'ml-1' : 'mr-1' }}">[{{ strtoupper($item['action']) }}]</span>
                                                            @endif
                                                            <span
                                                                class="text-slate-700 dark:text-slate-300">{{ $item['key'] }}</span>
                                                        @endif
                                                    </div>
                                                    <div
                                                        class="font-mono text-slate-400 dark:text-slate-500 whitespace-nowrap">
                                                        @if (isset($item['event']))
                                                            {{-- Instant event --}}
                                                        @elseif($item['duration'] !== null)
                                                            @if ($item['duration'] < 0.01)
                                                                <span title="{{ $item['duration'] }}ms">&lt;
                                                                    0.01ms</span>
                                                            @else
                                                                {{ number_format($item['duration'], 2) }}{{ __('atlas::atlas.ms') }}
                                                            @endif
                                                        @else
                                                            <span
                                                                class="text-[9px] bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-slate-400 uppercase font-bold tracking-tighter">Defined</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if (isset($step['atlas_note']))
                                <div
                                    class="bg-blue-50/50 dark:bg-blue-900/10 border-t border-slate-100 dark:border-slate-800 p-4">
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 flex items-start gap-2">
                                        <svg class="w-4 h-4 text-blue-400 dark:text-blue-500 flex-shrink-0" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span class="italic"><strong>{{ __('atlas::atlas.atlas_note') }}</strong>
                                            {{ $step['atlas_note'] }}</span>
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection
