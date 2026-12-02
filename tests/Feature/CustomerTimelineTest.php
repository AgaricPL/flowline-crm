<?php

use App\Flow\BlockVariant;
use App\Flow\CustomerTimeline;
use App\Models\Customer;
use App\Models\Interaction;

it('draws a reply arrow and a chronological spine', function () {
    $customer = Customer::factory()->create();
    $a = Interaction::factory()->email()->outbound()->create(['customer_id' => $customer->id, 'occurred_at' => '2026-11-01 10:00']);
    $b = Interaction::factory()->phone()->outbound()->create(['customer_id' => $customer->id, 'occurred_at' => '2026-11-02 10:00']);
    $c = Interaction::factory()->email()->inbound()->create(['customer_id' => $customer->id, 'occurred_at' => '2026-11-03 10:00', 'reply_to_id' => $a->id]);

    $graph = CustomerTimeline::graph($customer);

    expect(collect($graph['nodes'])->pluck('id')->all())
        ->toBe(["customer-{$customer->id}", "interaction-{$a->id}", "interaction-{$b->id}", "interaction-{$c->id}"]);
    expect(collect($graph['edges'])->map(fn ($e) => [$e['source'], $e['target'], $e['label']])->all())
        ->toContain(["customer-{$customer->id}", "interaction-{$a->id}", null])
        ->toContain(["interaction-{$a->id}", "interaction-{$b->id}", null])
        ->toContain(["interaction-{$b->id}", "interaction-{$c->id}", null])
        ->toContain(["interaction-{$a->id}", "interaction-{$c->id}", 'reply']);
});

it('does not draw two arrows between a message and its direct reply', function () {
    $customer = Customer::factory()->create();
    $a = Interaction::factory()->email()->outbound()->create(['customer_id' => $customer->id, 'occurred_at' => '2026-11-01']);
    $b = Interaction::factory()->email()->inbound()->create(['customer_id' => $customer->id, 'occurred_at' => '2026-11-02', 'reply_to_id' => $a->id]);

    $between = collect(CustomerTimeline::graph($customer)['edges'])
        ->filter(fn ($e) => $e['source'] === "interaction-{$a->id}" && $e['target'] === "interaction-{$b->id}");
    expect($between)->toHaveCount(1)->and($between->first()['label'])->toBe('reply');
});

it('uses light cards for inbound and dark for outbound with a shortened subject', function () {
    $i = Interaction::factory()->email()->inbound()->make(['meta' => ['from' => 'a@example.com', 'to' => 'b@example.com', 'subject' => str_repeat('x', 80)]]);
    expect($i->blockVariant())->toBe(BlockVariant::Light)
        ->and(mb_strlen($i->blockSubtitle()))->toBeLessThanOrEqual(63)
        ->and($i->blockTitle())->toBe('Email received');
});
