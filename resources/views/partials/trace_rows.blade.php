@foreach($traces as $trace)
    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors group cursor-pointer" @click="toggleTrace('{{ $trace->id }}')">
        <td class="px-6 py-4">
            <div class="w-5 h-5 border-2 rounded transition-all flex items-center justify-center"
                 :class="selectedTraces.includes('{{ $trace->id }}') ? 'bg-blue-600 border-blue-600' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800'">
                <svg x-show="selectedTraces.includes('{{ $trace->id }}')" class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
            </div>
        </td>
        <td class="px-6 py-4">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold font-mono {{ $trace->status >= 400 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' }}">
                {{ $trace->status }}
            </span>
        </td>
        <td class="px-6 py-4 font-bold text-slate-500 dark:text-slate-400 text-xs uppercase">{{ $trace->method }}</td>
        <td class="px-6 py-4 text-sm font-medium text-slate-700 dark:text-slate-300 truncate max-w-md">
            <div class="flex items-center gap-2">
                {{ $trace->uri }}
                @if($trace->has_n_plus_one)
                    <span class="bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400 text-[10px] font-black px-1.5 py-0.5 rounded uppercase tracking-tighter">N+1</span>
                @endif
            </div>
        </td>
        <td class="px-6 py-4 {{ app()->getLocale() === 'ar' ? 'text-left' : 'text-right' }} font-mono text-sm {{ $trace->duration > 500 ? 'text-red-600 dark:text-red-400 font-bold' : 'text-slate-600 dark:text-slate-400' }}">
            {{ number_format($trace->duration, 2) }}{{ __('atlas::atlas.ms') }}
        </td>
        <td class="px-6 py-4 {{ app()->getLocale() === 'ar' ? 'text-left' : 'text-right' }} text-xs text-slate-400 dark:text-slate-500">
            {{ date('Y-m-d H:i:s', (int)$trace->startTime) }}
        </td>
        <td class="px-6 py-4 text-right">
            <a href="{{ route('atlas.show', $trace->id) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 font-bold text-xs uppercase tracking-tight" @click.stop>{{ __('atlas::atlas.details') }}</a>
        </td>
    </tr>
@endforeach
