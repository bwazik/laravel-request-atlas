<?php

namespace RequestAtlas\Watchers;

use RequestAtlas\Services\AtlasCollector;

class ViewWatcher
{
    protected AtlasCollector $collector;

    /**
     * @var array<string, string> Map of view object hashes to Atlas node IDs.
     */
    protected array $viewStack = [];

    public function __construct(AtlasCollector $collector)
    {
        $this->collector = $collector;
    }

    public function register($events): void
    {
        // We start the node when the view is being "created"
        $events->listen('creating:*', [$this, 'handleViewStart']);
        
        // We end the node when the view is "composed" (all data attached)
        $events->listen('composing:*', [$this, 'handleViewEnd']);
    }

    /**
     * Triggered when Laravel begins creating a view instance.
     */
    public function handleViewStart(string $eventName, array $data): void
    {
        $view = $data[0] ?? null;
        if (!$view) return;

        $viewName = str_replace('creating: ', '', $eventName);
        $viewHash = spl_object_hash($view);

        $id = $this->collector->startNode(
            type: 'view',
            label: "View: {$viewName}",
            payload: [
                'view' => $viewName
            ]
        );

        $this->viewStack[$viewHash] = $id;
    }

    /**
     * Triggered when Laravel finishes composing the view.
     */
    public function handleViewEnd(string $eventName, array $data): void
    {
        $view = $data[0] ?? null;
        if (!$view) return;

        $viewHash = spl_object_hash($view);

        if (isset($this->viewStack[$viewHash])) {
            $this->collector->endNode($this->viewStack[$viewHash]);
            unset($this->viewStack[$viewHash]);
        }
    }
}