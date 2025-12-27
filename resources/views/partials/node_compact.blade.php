<div class="mb-1">
    <div class="flex items-center justify-between text-[10px] py-1 border-b border-slate-50 dark:border-slate-800">
        <div class="flex items-center gap-2 truncate">
            <span class="font-black uppercase text-slate-400 w-16">{{ $node->type }}</span>
            <span class="truncate text-slate-600 dark:text-slate-400">{{ $node->label }}</span>
            @if(isset($node->is_n_plus_one) && $node->is_n_plus_one)
                <span class="bg-red-500 text-white text-[7px] font-black px-1 rounded uppercase tracking-tighter shrink-0">N+1 (x{{ $node->n_plus_one_count }})</span>
            @endif
        </div>
        <span class="font-mono text-slate-400 whitespace-nowrap">
            @if($node->duration < 0.01 && $node->duration !== null)
                &lt; 0.01ms
            @else
                {{ number_format($node->duration, 1) }}{{ __('atlas::atlas.ms') }}
            @endif
        </span>
    </div>
    @if(isset($children[$node->id]))
        <div class="ml-4 border-l border-slate-100 pl-2">
            @foreach($children[$node->id] as $child)
                @include('atlas::partials.node_compact', ['node' => $child, 'children' => $children])
            @endforeach
        </div>
    @endif
</div>
