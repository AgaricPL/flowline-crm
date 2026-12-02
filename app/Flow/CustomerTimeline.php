<?php

namespace App\Flow;

use App\Enums\Direction;
use App\Models\Customer;

/**
 * Builds the customer Timeline: interactions in time order, with a customer
 * marker wherever the turn passes to the customer ("our mail → customer →
 * their mail").
 */
final class CustomerTimeline
{
    /**
     * @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, mixed>>}
     */
    public static function graph(Customer $customer): array
    {
        // interactions() already orders by occurred_at, then id.
        $interactions = $customer->interactions()->get()->values();
        $cards = [];

        foreach (BlockGraph::fromBlocks($interactions)['nodes'] as $node) {
            $cards[$node['id']] = $node;
        }

        $chain = [];
        $nodes = [];
        $turns = 0;
        $lastWasOutbound = false;

        $addTurn = function () use ($customer, &$chain, &$nodes, &$turns): void {
            $turns++;
            $id = "customer-{$customer->id}-turn-{$turns}";
            $chain[] = $id;
            $nodes[] = [
                'id' => $id,
                'kind' => 'customer-turn',
                'title' => $customer->name,
                'subtitle' => null,
                'icon' => 'customer',
                'date' => null,
                'variant' => BlockVariant::Light->value,
            ];
        };

        foreach ($interactions as $index => $interaction) {
            $inbound = $interaction->direction === Direction::Inbound;

            if ($inbound && ($chain === [] || $lastWasOutbound)) {
                $addTurn();
            }

            $chain[] = $interaction->blockId();
            $nodes[] = $cards[$interaction->blockId()];
            $lastWasOutbound = ! $inbound;

            $next = $interactions->get($index + 1);

            if (! $inbound && ($next === null || $next->direction === Direction::Inbound)) {
                $addTurn();
                $lastWasOutbound = false;
            }
        }

        $edges = [];
        $previous = [];

        for ($index = 1; $index < count($chain); $index++) {
            $previous[$chain[$index]] = $chain[$index - 1];
            $edges[] = self::edge(new BlockEdge($chain[$index - 1], $chain[$index]));
        }

        foreach ($interactions as $interaction) {
            if ($interaction->reply_to_id === null) {
                continue;
            }

            $parent = 'interaction-'.$interaction->reply_to_id;

            if (! isset($cards[$parent]) || self::joinedByChain($previous, $parent, $interaction->blockId())) {
                continue;
            }

            $edges[] = self::edge(new BlockEdge($parent, $interaction->blockId(), 'reply'));
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * @param  array<string, string>  $previous
     */
    private static function joinedByChain(array $previous, string $parent, string $child): bool
    {
        $before = $previous[$child] ?? null;

        if ($before === $parent) {
            return true;
        }

        return $before !== null
            && ! str_starts_with($before, 'interaction-')
            && ($previous[$before] ?? null) === $parent;
    }

    /**
     * @return array{id: string, source: string, target: string, label: ?string}
     */
    private static function edge(BlockEdge $edge): array
    {
        return [
            'id' => $edge->id(),
            'source' => $edge->source,
            'target' => $edge->target,
            'label' => $edge->label,
        ];
    }
}
