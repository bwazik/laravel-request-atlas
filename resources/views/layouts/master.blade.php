<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
    x-data="{
        darkMode: localStorage.getItem('atlas_dark_mode') === 'true',
        toggleDarkMode() {
            this.darkMode = !this.darkMode;
            localStorage.setItem('atlas_dark_mode', this.darkMode);
        }
    }" :class="{ 'dark': darkMode }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - {{ __('atlas::atlas.request_atlas') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        dark: {
                            bg: '#0f172a',
                            card: '#1e293b',
                            border: '#334155'
                        }
                    }
                }
            }
        }
    </script>
    <script defer src="https://unpkg.com/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('atlas', {
                search: '',
            })
        })
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@200;300;400;500;700;800;900&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: {!! app()->getLocale() === 'ar' ? "'Tajawal', sans-serif" : "'Outfit', sans-serif" !!} !important;
        }

        [x-cloak] {
            display: none !important;
        }
    </style>
    @stack('styles')
</head>

<body
    class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased min-h-screen pb-12 transition-colors duration-300"
    x-data="{
        selectedTraces: [],
        toggleTrace(id) {
            if (this.selectedTraces.includes(id)) {
                this.selectedTraces = this.selectedTraces.filter(i => i !== id);
            } else if (this.selectedTraces.length < 2) {
                this.selectedTraces.push(id);
            }
        },
        compare() {
            if (this.selectedTraces.length === 2) {
                window.location.href = `/atlas/compare/${this.selectedTraces[0]}/${this.selectedTraces[1]}`;
            }
        }
    }">

    <header
        class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-6 py-4 sticky top-0 z-50 shadow-sm">
        <div class="max-w-6xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-4">
                @yield('header_left')
                <div class="bg-blue-600 text-white px-3 py-1 rounded text-sm font-bold tracking-wider hidden sm:block">
                    {{ __('atlas::atlas.request_atlas') }}
                </div>

                <!-- Dark Mode Toggle -->
                <button @click="toggleDarkMode()"
                    class="p-2 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700 transition shadow-inner flex items-center justify-center">
                    <svg x-show="!darkMode" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <svg x-show="darkMode" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>

                <!-- Language Toggle -->
                <a href="{{ route('atlas.locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
                    class="bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-400 px-2 py-1 rounded text-[10px] font-bold transition flex items-center gap-1">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
                    </svg>
                    {{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}
                </a>

                <!-- Glossary Link -->
                <a href="{{ route('atlas.glossary') }}"
                    class="text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition p-1"
                    title="{{ __('atlas::atlas.glossary') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </a>

                @hasSection('page_title')
                    <h1 class="text-lg font-semibold dark:text-slate-200 @yield('page_title_class')">@yield('page_title')</h1>
                @endif
            </div>

            <div class="flex items-center gap-4">
                @yield('header_right')
            </div>
        </div>
    </header>

    <main class="@yield('main_class', 'p-8 max-w-6xl mx-auto w-full')">
        @yield('content')
    </main>

    @stack('scripts')
</body>

</html>
