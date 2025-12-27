<?php

namespace RequestAtlas\Http\Controllers;

use Illuminate\Http\Request;
use RequestAtlas\Data\Trace;
use RequestAtlas\Support\TreeBuilder;
use RequestAtlas\Support\TimelineLayout;
use RequestAtlas\Support\ViewDataFactory;
use RequestAtlas\Contracts\StorageDriver;

class AtlasController
{
    public function changeLocale(string $locale)
    {
        if (in_array($locale, ['en', 'ar'])) {
            session(['atlas_locale' => $locale]);
        }

        return redirect()->back();
    }

    protected function applyLocale()
    {
        if (session()->has('atlas_locale')) {
            app()->setLocale(session('atlas_locale'));
        }
    }

    public function index(StorageDriver $storage, Request $request)
    {
        $this->applyLocale();
        $limit = $request->get('limit', 10);
        $search = $request->get('search');
        $cursor = $request->get('cursor');

        $traces = $storage->latest($limit, [
            'cursor' => $cursor,
        ]);

        // Simple in-memory search for now since the driver latest doesn't support it yet
        if ($search) {
            $traces = array_filter($traces, function ($trace) use ($search) {
                return str_contains(strtolower($trace->uri), strtolower($search)) ||
                    str_contains(strtolower($trace->id), strtolower($search));
            });
        }

        // If it's an AJAX request, return JSON for the Load More functionality
        if ($request->ajax()) {
            return response()->json([
                'html' => view('atlas::partials.trace_rows', ['traces' => $traces])->render(),
                'next_cursor' => !empty($traces) ? end($traces)->id : null,
                'has_more' => count($traces) >= $limit,
            ]);
        }

        return view('atlas::index', [
            'traces' => $traces,
            'search' => $search,
            'nextCursor' => !empty($traces) ? end($traces)->id : null,
        ]);
    }

    public function glossary()
    {
        $this->applyLocale();
        return view('atlas::glossary');
    }

    public function clear(StorageDriver $storage)
    {
        $storage->clear();

        return redirect()->route('atlas.index');
    }

    public function compare(string $baseId, string $compareId, StorageDriver $storage, TreeBuilder $treeBuilder, TimelineLayout $timelineLayout, ViewDataFactory $viewDataFactory)
    {
        $this->applyLocale();
        $baseTrace = $storage->find($baseId);
        $compareTrace = $storage->find($compareId);

        if (!$baseTrace || !$compareTrace) {
            abort(404, "One or both traces not found.");
        }

        return view('atlas::compare', [
            'base' => $this->prepareTraceData($baseTrace, $treeBuilder, $timelineLayout, $viewDataFactory),
            'compare' => $this->prepareTraceData($compareTrace, $treeBuilder, $timelineLayout, $viewDataFactory),
        ]);
    }

    public function show(string $traceId, StorageDriver $storage, TreeBuilder $treeBuilder, TimelineLayout $timelineLayout, Request $request, ViewDataFactory $viewDataFactory)
    {
        $this->applyLocale();
        $trace = $storage->find($traceId);

        if (!$trace) {
            abort(404, "Trace [{$traceId}] not found.");
        }

        $hideInternals = config('atlas.view.hide_internals', true);

        if ($request->has('full')) {
            $hideInternals = false;
        } elseif ($request->has('simple')) {
            $hideInternals = true;
        }

        $tree = $treeBuilder->build($trace, $hideInternals);

        // Get all kept nodes for timeline calculation
        $keptNodes = [];
        foreach ($tree['roots'] as $root) {
            $this->flattenTree($root, $tree['children'], $keptNodes);
        }

        $timeline = $timelineLayout->calculate($trace, $keptNodes);

        // Calculate flow and lifecycle data using factory
        $flow = $viewDataFactory->getSimpleFlowData($trace, $tree);
        $lifecycle = $viewDataFactory->getLifecycleData($trace, $flow, $tree);

        return view('atlas::show', [
            'trace' => $trace,
            'roots' => $tree['roots'],
            'children' => $tree['children'],
            'timeline' => $timeline,
            'flow' => $flow,
            'lifecycle' => $lifecycle,
            'hideInternals' => $hideInternals,
            'viewMode' => $request->get('view', 'tree'),
        ]);
    }

    private function prepareTraceData($trace, $treeBuilder, $timelineLayout, $viewDataFactory)
    {
        $tree = $treeBuilder->build($trace, true);
        $keptNodes = [];
        foreach ($tree['roots'] as $root) {
            $this->flattenTree($root, $tree['children'], $keptNodes);
        }

        $flow = $viewDataFactory->getSimpleFlowData($trace, $tree);

        return [
            'trace' => $trace,
            'timeline' => $timelineLayout->calculate($trace, $keptNodes),
            'roots' => $tree['roots'],
            'children' => $tree['children'],
            'stats' => array_merge(
                $viewDataFactory->getCategoricalStats($trace, $tree),
                ['has_n_plus_one' => $flow['stats']['has_n_plus_one'] ?? false]
            )
        ];
    }

    private function flattenTree($node, $childrenMap, &$result)
    {
        $result[] = $node;
        if (isset($childrenMap[$node->id])) {
            foreach ($childrenMap[$node->id] as $child) {
                $this->flattenTree($child, $childrenMap, $result);
            }
        }
    }
}