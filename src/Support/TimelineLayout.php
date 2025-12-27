<?php

namespace RequestAtlas\Support;

use RequestAtlas\Data\Node;
use RequestAtlas\Data\Trace;

class TimelineLayout
{
    /**
     * Calculate position and dimensions for timeline nodes.
     */
    public function calculate(Trace $trace, array $nodes): array
    {
        $totalDuration = $trace->duration ?: 1;
        $maxDepth = 0;
        $processedNodes = [];

        // Build a temporary map for depth calculation
        $nodesById = [];
        foreach ($nodes as $node) {
            $nodesById[$node->id] = $node;
        }

        foreach ($nodes as $node) {
            $depth = $this->calculateDepth($node, $nodesById);
            $maxDepth = max($maxDepth, $depth);

            // startOffset is in microseconds, convert to ms for percentage
            $startMs = $node->startOffset / 1000;
            $left = ($startMs / $totalDuration) * 100;
            $width = ($node->duration / $totalDuration) * 100;

            // Ensure a minimum visible width for instantaneous events
            $width = max($width, 0.5);

            $processedNodes[] = [
                'node' => $node,
                'left' => round($left, 4),
                'width' => round($width, 4),
                'depth' => $depth,
            ];
        }

        return [
            'nodes' => $processedNodes,
            'maxDepth' => $maxDepth,
            'totalDuration' => $totalDuration,
        ];
    }

    protected function calculateDepth(Node $node, array $nodesById): int
    {
        $depth = 0;
        $current = $node;

        while ($current->parentId && isset($nodesById[$current->parentId])) {
            $depth++;
            $current = $nodesById[$current->parentId];
        }

        return $depth;
    }
}
