<?php

namespace RequestAtlas\Watchers;

use Illuminate\Routing\Events\RouteMatched;
use RequestAtlas\Services\AtlasCollector;

class ControllerWatcher
{
    protected AtlasCollector $collector;

    public function __construct(AtlasCollector $collector)
    {
        $this->collector = $collector;
    }

    public function register($events): void
    {
        $events->listen(RouteMatched::class, [$this, 'handleRouteMatched']);
    }

    public function handleRouteMatched(RouteMatched $event): void
    {
        $action = $event->route->getActionName();
        
        // Skip Closures as they are handled by the fallback logic
        if ($action === 'Closure') {
            return;
        }

        $id = $this->collector->startNode(
            type: 'controller',
            label: $action,
            payload: [
                'method' => $event->request->method(),
                'uri' => $event->route->uri(),
                'action' => $action,
            ]
        );

        $this->collector->setControllerNodeId($id);
    }
}
