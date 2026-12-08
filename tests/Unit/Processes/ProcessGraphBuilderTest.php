<?php

use App\Processes\ProcessChecker;
use App\Processes\ProcessFormat;
use App\Processes\ProcessGraphBuilder;

it('draws broken links to ghost cards', function () {
    $check = (new ProcessChecker)->check(file_get_contents(base_path('docs/examples/unknown-next.yaml')), ProcessFormat::Yaml);
    $graph = (new ProcessGraphBuilder)->build($check);
    $ghost = collect($graph['nodes'])->firstWhere('id', 'missing-call_back');
    $edge = collect($graph['edges'])->firstWhere('target', 'missing-call_back');
    expect($ghost['ghost'])->toBeTrue()->and($edge['broken'])->toBeTrue()
        ->and(collect($graph['nodes'])->firstWhere('id', 'step-first')['errors'])
        ->toContain("Step 'first' points to unknown step 'call_back'.");
});

it('labels condition and switch arrows and marks the start', function () {
    $check = (new ProcessChecker)->check(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), ProcessFormat::Yaml);
    $graph = (new ProcessGraphBuilder)->build($check);
    $labels = collect($graph['edges'])->pluck('label')->filter()->values()->all();

    expect(collect($graph['nodes'])->firstWhere('id', 'step-offer_sent')['is_start'])->toBeTrue()
        ->and($labels)->toContain('yes')->toContain('no')->toContain('A demo');
});

it('returns null when the document cannot be drawn', function () {
    expect((new ProcessGraphBuilder)->build((new ProcessChecker)->check("version: 1\n", ProcessFormat::Yaml)))->toBeNull();
});
