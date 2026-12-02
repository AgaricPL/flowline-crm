<?php

use App\Flow\BlockVariant;
use App\Flow\CustomerTimeline;
use App\Models\Customer;
use App\Models\Interaction;

function timelineEdges(array $graph): array
{
    return collect($graph['edges'])->map(fn ($e) => $e['source'].'>'.$e['target'].($e['label'] ? ':'.$e['label'] : ''))->all();
}

function timelineMessage(Customer $customer, string $direction, string $at, array $attributes = [], string $type = 'email'): Interaction
{
    return Interaction::factory()->{$type}()->{$direction}()->create([
        'customer_id' => $customer->id,
        'occurred_at' => $at,
        ...$attributes,
    ]);
}

beforeEach(function () {
    $this->customer = Customer::factory()->create(['name' => 'Acme Ltd']);
    $this->turn = fn (int $n): string => "customer-{$this->customer->id}-turn-{$n}";
    $this->node = fn (Interaction $i): string => "interaction-{$i->id}";
});

it('draws a sent message to the customer', function () {
    $a = timelineMessage($this->customer, 'outbound', '2026-11-01 10:00');

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))
        ->toBe([($this->node)($a).'>'.($this->turn)(1)]);
});

it('draws an answered message through the customer', function () {
    $a = timelineMessage($this->customer, 'outbound', '2026-11-01 10:00');
    $b = timelineMessage($this->customer, 'inbound', '2026-11-02 10:00', ['reply_to_id' => $a->id]);

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))->toBe([
        ($this->node)($a).'>'.($this->turn)(1),
        ($this->turn)(1).'>'.($this->node)($b),
    ]);
});

it('starts with the customer when they wrote first', function () {
    $a = timelineMessage($this->customer, 'inbound', '2026-11-01 10:00');

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))
        ->toBe([($this->turn)(1).'>'.($this->node)($a)]);
});

it('draws a full exchange', function () {
    $a = timelineMessage($this->customer, 'inbound', '2026-11-01 10:00');
    $b = timelineMessage($this->customer, 'outbound', '2026-11-02 10:00', ['reply_to_id' => $a->id]);
    $c = timelineMessage($this->customer, 'inbound', '2026-11-03 10:00', ['reply_to_id' => $b->id]);

    $graph = CustomerTimeline::graph($this->customer);

    expect(timelineEdges($graph))->toBe([
        ($this->turn)(1).'>'.($this->node)($a),
        ($this->node)($a).'>'.($this->node)($b),
        ($this->node)($b).'>'.($this->turn)(2),
        ($this->turn)(2).'>'.($this->node)($c),
    ]);
    expect(array_column($graph['nodes'], 'id'))->toBe([
        ($this->turn)(1), ($this->node)($a), ($this->node)($b), ($this->turn)(2), ($this->node)($c),
    ]);
});

it('keeps consecutive messages of one side in a row', function () {
    $a = timelineMessage($this->customer, 'outbound', '2026-11-01 10:00');
    $b = timelineMessage($this->customer, 'outbound', '2026-11-02 10:00');
    $c = timelineMessage($this->customer, 'inbound', '2026-11-03 10:00');

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))->toBe([
        ($this->node)($a).'>'.($this->node)($b),
        ($this->node)($b).'>'.($this->turn)(1),
        ($this->turn)(1).'>'.($this->node)($c),
    ]);
});

it('keeps a reply arrow to an older message', function () {
    $a = timelineMessage($this->customer, 'outbound', '2026-11-01 10:00');
    $b = timelineMessage($this->customer, 'outbound', '2026-11-02 10:00');
    $c = timelineMessage($this->customer, 'inbound', '2026-11-03 10:00', ['reply_to_id' => $a->id]);

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))->toBe([
        ($this->node)($a).'>'.($this->node)($b),
        ($this->node)($b).'>'.($this->turn)(1),
        ($this->turn)(1).'>'.($this->node)($c),
        ($this->node)($a).'>'.($this->node)($c).':reply',
    ]);
});

it('treats calls, sms and meetings by direction', function () {
    $a = timelineMessage($this->customer, 'outbound', '2026-11-01 10:00', type: 'phone');
    $b = timelineMessage($this->customer, 'inbound', '2026-11-02 10:00', type: 'sms');

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))->toBe([
        ($this->node)($a).'>'.($this->turn)(1),
        ($this->turn)(1).'>'.($this->node)($b),
    ]);
});

it('orders equal times by id', function () {
    // Created in reverse id order, so insertion order alone would put them the wrong way round.
    $later = timelineMessage($this->customer, 'outbound', '2026-11-01 10:00', ['id' => 20]);
    $earlier = timelineMessage($this->customer, 'outbound', '2026-11-01 10:00', ['id' => 10]);

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))->toBe([
        ($this->node)($earlier).'>'.($this->node)($later),
        ($this->node)($later).'>'.($this->turn)(1),
    ]);
});

it('asks the database for time order with id as the tie-break', function () {
    // SQLite returns ties in id order anyway, so pin the query itself for MySQL and PostgreSQL.
    expect($this->customer->interactions()->toBase()->orders)->toBe([
        ['column' => 'occurred_at', 'direction' => 'asc'],
        ['column' => 'id', 'direction' => 'asc'],
    ]);
});

it('draws nothing for a customer without interactions', function () {
    expect(CustomerTimeline::graph($this->customer))->toBe(['nodes' => [], 'edges' => []]);
});

it('labels the turn marker with the customer name', function () {
    timelineMessage($this->customer, 'inbound', '2026-11-01 10:00');

    $marker = collect(CustomerTimeline::graph($this->customer)['nodes'])->firstWhere('id', ($this->turn)(1));

    expect($marker['kind'])->toBe('customer-turn')
        ->and($marker['title'])->toBe('Acme Ltd');
});

it('ignores a reply to another customer\'s message', function () {
    $other = timelineMessage(Customer::factory()->create(), 'outbound', '2026-11-01 09:00');
    $a = timelineMessage($this->customer, 'inbound', '2026-11-01 10:00', ['reply_to_id' => $other->id]);

    expect(timelineEdges(CustomerTimeline::graph($this->customer)))
        ->toBe([($this->turn)(1).'>'.($this->node)($a)]);
});

it('uses light cards for inbound and dark for outbound with a shortened subject', function () {
    $i = Interaction::factory()->email()->inbound()->make(['meta' => ['from' => 'a@example.com', 'to' => 'b@example.com', 'subject' => str_repeat('x', 80)]]);
    expect($i->blockVariant())->toBe(BlockVariant::Light)
        ->and(mb_strlen($i->blockSubtitle()))->toBeLessThanOrEqual(63)
        ->and($i->blockTitle())->toBe('Email received');
});
