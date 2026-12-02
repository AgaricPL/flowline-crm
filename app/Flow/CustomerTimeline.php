<?php

namespace App\Flow;

use App\Models\Customer;

final class CustomerTimeline
{
    /**
     * @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, mixed>>}
     */
    public static function graph(Customer $customer): array
    {
        $interactions = $customer->interactions()->orderBy('occurred_at')->orderBy('id')->get();
        $graph = BlockGraph::fromBlocks([$customer, ...$interactions]);

        $ids = array_column($graph['nodes'], 'id');
        $joined = [];

        foreach ($graph['edges'] as $edge) {
            $joined[$edge['source'].'>'.$edge['target']] = true;
        }

        for ($index = 0; $index < count($ids) - 1; $index++) {
            $source = $ids[$index];
            $target = $ids[$index + 1];

            if (isset($joined[$source.'>'.$target])) {
                continue;
            }

            $edge = new BlockEdge($source, $target);
            $graph['edges'][] = [
                'id' => $edge->id(),
                'source' => $edge->source,
                'target' => $edge->target,
                'label' => $edge->label,
            ];
        }

        return $graph;
    }
}
