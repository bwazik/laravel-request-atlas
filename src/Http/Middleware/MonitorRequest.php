<?php

namespace RequestAtlas\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RequestAtlas\Services\AtlasCollector;

class MonitorRequest
{
    protected AtlasCollector $collector;

    public function __construct(AtlasCollector $collector)
    {
        $this->collector = $collector;
    }

    public function handle(Request $request, Closure $next)
    {
        // 1. Start the main request node
        $nodeId = $this->collector->startNode('request', $request->path(), [
            'method' => $request->method(),
            'path' => $request->path(),
        ]);

        try {
            return $next($request);
        } finally {
            // ... (rest of finally block)
            // If a controller node was started by the ControllerWatcher, close it now
            if ($controllerId = $this->collector->getControllerNodeId()) {
                $this->collector->endNode($controllerId);
            }

            // After execution, we might have route info
            $extraPayload = [];
            $route = $request->route();
            
            if ($route) {
                $action = $route->getActionName();
                $extraPayload['route'] = $action;
                $extraPayload['uri'] = $route->uri();
                $extraPayload['middleware'] = $route->gatherMiddleware();
            }

            // Ensure we close the node
            $this->collector->endNode($nodeId, $extraPayload);
        }
    }
}
