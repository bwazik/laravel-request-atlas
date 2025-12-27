<?php

namespace RequestAtlas\Support;

use Illuminate\Support\Str;
use RequestAtlas\Data\Node;
use RequestAtlas\Data\Trace;

class ViewDataFactory
{
    public function getSimpleFlowData(Trace $trace, array $tree): array
    {
        $controller = null;
        $queries = [];
        $queryCount = 0;
        $totalQueryTime = 0;
        $fingerprints = []; // Track duplicate queries for N+1

        // Helper to recursively find nodes
        $finder = function ($nodes) use (&$finder, &$controller, &$queries, &$queryCount, &$totalQueryTime, &$fingerprints, $tree) {
            foreach ($nodes as $node) {
                if ($node->type === 'controller' && !$controller) {
                    $controller = $node;
                    if (!isset($controller->payload['file_path'])) {
                        $controller->payload['file_path'] = $this->getControllerFile($controller->label);
                    }
                }

                if ($node->type === 'database') {
                    $sql = $node->payload['raw_sql'] ?? $node->label;
                    $table = $this->extractTableName($sql);
                    
                    // Track for N+1: Use raw SQL as fingerprint
                    $fingerprint = md5($node->payload['raw_sql'] ?? $node->label);
                    $fingerprints[$fingerprint] = ($fingerprints[$fingerprint] ?? 0) + 1;

                    if (!isset($queries[$table])) {
                        $queries[$table] = [
                            'name' => $table,
                            'count' => 0,
                            'duration' => 0,
                            'items' => []
                        ];
                    }

                    $queries[$table]['count']++;
                    $queries[$table]['duration'] += $node->duration;
                    
                    // Attach n_plus_one flag to the node object dynamically for the view
                    $node->is_n_plus_one = false; // Will be updated after full loop
                    $node->fingerprint = $fingerprint;

                    $queries[$table]['items'][] = $node;

                    $queryCount++;
                    $totalQueryTime += $node->duration;
                }

                if (isset($tree['children'][$node->id])) {
                    $finder($tree['children'][$node->id]);
                }
            }
        };

        $finder($tree['roots']);

        $hasNPlusOne = false;
        $ignoredPatterns = config('atlas.ignore.n_plus_one', []);

        // Mark nodes as N+1 if their fingerprint appears more than once
        foreach ($queries as $table => &$group) {
            // Skip N+1 logic if the table matches ignored patterns
            $isIgnored = false;
            foreach ($ignoredPatterns as $pattern) {
                if (Str::is($pattern, $table)) {
                    $isIgnored = true;
                    break;
                }
            }

            if ($isIgnored) {
                continue;
            }

            foreach ($data['items'] ?? $group['items'] as &$node) {
                if (($fingerprints[$node->fingerprint] ?? 0) > 1) {
                    $node->is_n_plus_one = true;
                    $node->n_plus_one_count = $fingerprints[$node->fingerprint];
                    $hasNPlusOne = true;
                }
            }
        }

        return [
            'controller' => $controller,
            'queries' => $queries,
            'stats' => [
                'queries' => $queryCount,
                'query_time' => $totalQueryTime,
                'has_n_plus_one' => $hasNPlusOne
            ]
        ];
    }

    public function getLifecycleData(Trace $trace, array $flow, array $tree): array
    {
        $steps = [];

        $addStep = function ($phase, $title, $desc, $class, $icon, $color, $atlasNote = null, $extra = [], $eduKey = null) use (&$steps) {
            $step = array_merge([
                'phase'   => $phase,
                'title'   => $title,
                'desc'    => $desc,
                'class'   => $class,
                'icon'    => $icon,
                'color'   => $color,
                'edu_key' => $eduKey,
            ], $extra);

            if ($atlasNote) $step['atlas_note'] = $atlasNote;
            $steps[] = $step;
        };

        // 1. Entry Point
        $addStep(__('atlas::atlas.entry_point'), __('atlas::atlas.public_index'), 
            __('atlas::atlas.entry_point_desc'),
            'Illuminate\Foundation\Application', 'cube', 'slate',
            __('atlas::atlas.entry_point_note'), 
            ['file_path' => base_path('public/index.php')], 'entry_point'
        );

        // 2. Kernel & Boot
        $addStep(__('atlas::atlas.kernel'), __('atlas::atlas.http_kernel_boot'), 
            __('atlas::atlas.kernel_desc'),
            'Illuminate\Foundation\Http\Kernel', 'chip', 'slate',
            __('atlas::atlas.kernel_note'), [], 'kernel'
        );

        // 3. Middleware
        $middlewareNodes = $this->collectNodesByType($tree, 'middleware');
        $middlewareList = [];
        $totalTime = 0;

        $requestNode = collect($tree['roots'])->firstWhere('type', 'request');
        $controllerNode = $flow['controller'] ?? null;

        if ($requestNode && $controllerNode) {
            $totalTime = max(0, $controllerNode->startOffset - $requestNode->startOffset) / 1000;
        }

        if (empty($middlewareNodes)) {
            if ($requestNode && isset($requestNode->payload['middleware'])) {
                $middlewareList = array_map(fn($m) => ['label' => is_string($m) ? $m : 'Closure', 'duration' => null], $requestNode->payload['middleware']);
            }
        } else {
            $middlewareList = array_map(fn($n) => ['label' => $n->label, 'duration' => $n->duration], $middlewareNodes);
            if ($totalTime === 0) {
                $totalTime = array_sum(array_column($middlewareList, 'duration'));
            }
        }

        if (!empty($middlewareList)) {
            $addStep(__('atlas::atlas.middleware'), __('atlas::atlas.middleware_pipeline'), 
                __('atlas::atlas.middleware_desc', ['count' => count($middlewareList), 'time' => number_format($totalTime, 2) . __('atlas::atlas.ms')]),
                'Illuminate\Pipeline\Pipeline', 'filter', 'indigo',
                __('atlas::atlas.middleware_note'),
                [
                    'items' => $middlewareList,
                    'total_time' => $totalTime
                ], 'middleware'
            );
        }

        // 4. Routing
        $routeName = $trace->payload['route_name'] ?? 'anonymous';
        $addStep(__('atlas::atlas.routing'), __('atlas::atlas.route_matching'), 
            __('atlas::atlas.route_desc', ['method' => $trace->method, 'uri' => $trace->uri]),
            'Illuminate\Routing\Router', 'map', 'indigo',
            __('atlas::atlas.route_note'),
            ['route_name' => $routeName], 'routing'
        );

        // 5. Controller
        if ($flow['controller']) {
            $node = $flow['controller'];
            $method = $node->payload['method'] ?? 'unknown';
            $filePath = $node->payload['file_path'] ?? $this->getControllerFile($node->label);
            
            $addStep(__('atlas::atlas.controller'), __('atlas::atlas.business_logic'), 
                __('atlas::atlas.controller_desc', ['controller' => $node->label, 'method' => $method]),
                $node->label, 'code', 'purple',
                __('atlas::atlas.controller_note'),
                [
                    'duration' => $node->duration, 
                    'method' => $method, 
                    'file_path' => $filePath
                ], 'controller'
            );
        } else {
            $addStep(__('atlas::atlas.controller'), __('atlas::atlas.closure_action'), 
                __('atlas::atlas.closure_desc'), 'Closure', 'code', 'purple', null, [], 'controller');
        }

        // 6. Database
        if ($flow['stats']['queries'] > 0) {
            $addStep(__('atlas::atlas.database'), __('atlas::atlas.database_queries'), 
                __('atlas::atlas.database_desc', ['count' => $flow['stats']['queries'], 'time' => number_format($flow['stats']['query_time'], 2) . __('atlas::atlas.ms')]),
                'Illuminate\Database\Connection', 'database', 'amber',
                __('atlas::atlas.database_note'),
                ['queries' => $flow['queries'], 'stats' => $flow['stats']], 'database'
            );
        }

        // 7. Cache
        $cacheNodes = $this->collectNodesByType($tree, 'cache');
        if (!empty($cacheNodes)) {
            $hits = $misses = 0;
            $items = [];
            foreach ($cacheNodes as $node) {
                $action = $node->payload['action'] ?? 'unknown';
                $hit = $action === 'hit';
                
                if ($action === 'hit') $hits++;
                if ($action === 'miss') $misses++;

                $items[] = [
                    'action' => $action,
                    'key' => $node->payload['key'] ?? 'unknown',
                    'hit' => $hit,
                    'duration' => $node->duration
                ];
            }
            $addStep(__('atlas::atlas.cache'), __('atlas::atlas.cache_operations'), 
                __('atlas::atlas.cache_desc', ['hits' => $hits, 'misses' => $misses, 'count' => count($cacheNodes)]),
                'Illuminate\Cache\Repository', 'cache', 'cyan',
                __('atlas::atlas.cache_note'),
                ['items' => $items, 'stats' => ['hits' => $hits, 'misses' => $misses]], 'cache'
            );
        }

        // 8. Events
        $eventNodes = $this->collectNodesByType($tree, 'event');
        if (!empty($eventNodes)) {
            $addStep(__('atlas::atlas.events'), __('atlas::atlas.events_fired'), 
                "Broadcasted " . count($eventNodes) . " events.",
                'Illuminate\Events\Dispatcher', 'megaphone', 'pink',
                __('atlas::atlas.events_note'),
                ['items' => array_map(fn($n) => [
                    'event' => $n->payload['event'] ?? $n->label,
                    'duration' => $n->duration,
                    'is_framework' => !empty($n->payload['is_framework']),
                    'count' => $n->payload['count'] ?? 1
                ], $eventNodes)], 'events'
            );
        }

        // 9. External HTTP Calls
        $httpNodes = $this->collectNodesByType($tree, 'http_client');
        if (!empty($httpNodes)) {
            $addStep(__('atlas::atlas.external_http'), __('atlas::atlas.api_calls'), 
                __('atlas::atlas.http_desc', ['count' => count($httpNodes)]),
                'Illuminate\Http\Client', 'globe', 'teal',
                __('atlas::atlas.http_note'),
                ['items' => array_map(fn($n) => [
                    'url' => $n->payload['url'] ?? 'unknown',
                    'status' => $n->payload['status'] ?? 'unknown',
                    'duration' => $n->duration
                ], $httpNodes)], 'external_http'
            );
        }

        // 10. View Rendering
        $viewNodes = $this->collectNodesByType($tree, 'view');
        if (!empty($viewNodes)) {
            $items = array_map(fn($n) => [
                'view' => $n->payload['view'] ?? $n->label,
                'duration' => $n->duration,
                'file_path' => $this->getViewFile($n->payload['view'] ?? $n->label)
            ], $viewNodes);

            $addStep(__('atlas::atlas.view'), __('atlas::atlas.view_rendering'), 
                __('atlas::atlas.view_desc', ['count' => count($viewNodes)]),
                'Illuminate\View\View', 'eye', 'violet',
                __('atlas::atlas.view_note'),
                [
                    'items' => $items,
                    'file_path' => $items[0]['file_path'] ?? null
                ], 'view'
            );
        }

        // 11. Response
        $color = $trace->status >= 400 ? 'red' : 'green';
        $addStep(__('atlas::atlas.response'), __('atlas::atlas.response_delivered'), 
            __('atlas::atlas.response_desc', ['status' => $trace->status, 'time' => number_format($trace->duration, 2) . __('atlas::atlas.ms')]),
            'Illuminate\Http\Response', 'paper-airplane', $color,
            __('atlas::atlas.response_note'), [], 'response'
        );

        // 12. Termination
        $addStep(__('atlas::atlas.termination'), __('atlas::atlas.cleanup_phase'), 
            __('atlas::atlas.termination_desc'),
            'Illuminate\Foundation\Http\Kernel', 'stop', 'slate',
            __('atlas::atlas.termination_note'), [], 'termination'
        );

        return $steps;
    }

    public function getCategoricalStats(Trace $trace, array $tree): array
    {
        $stats = [
            'database' => ['count' => 0, 'duration' => 0],
            'cache' => ['count' => 0, 'duration' => 0],
            'view' => ['count' => 0, 'duration' => 0],
            'event' => ['count' => 0, 'duration' => 0],
            'http_client' => ['count' => 0, 'duration' => 0],
        ];

        $collector = function ($nodes) use (&$collector, &$stats, $tree) {
            foreach ($nodes as $node) {
                if (isset($stats[$node->type])) {
                    $stats[$node->type]['count']++;
                    $stats[$node->type]['duration'] += $node->duration;
                }
                if (isset($tree['children'][$node->id])) {
                    $collector($tree['children'][$node->id]);
                }
            }
        };

        $collector($tree['roots']);

        return $stats;
    }

    private function collectNodesByType(array $tree, string $type): array
    {
        $found = [];
        $collect = function ($nodes) use (&$collect, &$found, $type, $tree) {
            foreach ($nodes as $node) {
                if ($node->type === $type) {
                    $found[] = $node;
                }
                if (isset($tree['children'][$node->id])) {
                    $collect($tree['children'][$node->id]);
                }
            }
        };
        $collect($tree['roots']);
        return $found;
    }

    private function getControllerFile(string $action): ?string
    {
        try {
            if (str_contains($action, '@')) {
                [$class, $method] = explode('@', $action);
                return (new \ReflectionMethod($class, $method))->getFileName();
            }
            return (new \ReflectionClass($action))->getFileName();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function getViewFile(string $viewName): ?string
    {
        try {
            return view()->getFinder()->find($viewName);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function extractTableName($sql): string
    {
        $pattern = '/(?:from|into|update)\s+[`"\[]?([a-zA-Z0-9_\-]+)[`"\]]?/i';
        if (preg_match($pattern, $sql, $matches)) {
            return $matches[1];
        }
        return 'unknown';
    }
}
