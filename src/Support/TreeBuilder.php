<?php

namespace RequestAtlas\Support;

use RequestAtlas\Data\Node;
use RequestAtlas\Data\Trace;

class TreeBuilder
{
    /**
     * Build a hierarchical tree from a flat list of nodes.
     *
     * @param Trace $trace
     * @param bool $hideInternals
     * @return array
     */
    public function build(Trace $trace, bool $hideInternals = false): array
    {
        $allNodes = $trace->nodes;
        $internalPatterns = config('atlas.view.internal_patterns', [
            'illuminate:*',
            'atlas_*',
            'telescope_*',
            '*migrations*',
            '*information_schema*',
            '*cache*telescope*',
            'Framework Internal Events*',
        ]);
        
        // 1. First, identify which nodes we are actually keeping
        $keptNodes = [];
        $keptNodeIds = [];

        foreach ($allNodes as $node) {
            if ($hideInternals && $this->shouldHide($node, $internalPatterns)) {
                continue;
            }
            $keptNodes[] = $node;
            $keptNodeIds[] = $node->id;
        }

        // 2. Build the tree from the kept nodes
        $childrenMap = [];
        $roots = [];

        foreach ($keptNodes as $node) {
            // A node is a root if it has no parent, OR if its parent was filtered out
            if (!$node->parentId || !in_array($node->parentId, $keptNodeIds)) {
                $roots[] = $node;
            } else {
                $childrenMap[$node->parentId][] = $node;
            }
        }

        return [
            'roots' => $roots,
            'children' => $childrenMap,
        ];
    }

    /**
     * Determine if a node should be hidden based on internal patterns.
     */
    protected function shouldHide(Node $node, array $patterns): bool
    {
        $label = strtolower($node->label);

        foreach ($patterns as $pattern) {
            if (\Illuminate\Support\Str::is(strtolower($pattern), $label)) {
                return true;
            }
        }

        if ($node->type === 'database' && \Illuminate\Support\Str::contains($label, ['atlas_traces', 'atlas_nodes'])) {
            return true;
        }

        return false;
    }
}
