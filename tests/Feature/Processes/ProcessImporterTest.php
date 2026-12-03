<?php

use App\Models\Process;
use App\Processes\CheckResult;
use App\Processes\ProcessImporter;

it('stores the original as version 1 and revision 1', function () {
    $imported = app(ProcessImporter::class)->import(
        file_get_contents(base_path('docs/examples/offer-follow-up.yaml')),
        'offer-follow-up.yaml',
    );

    expect($imported)->toBeInstanceOf(Process::class)
        ->and($imported->name)->toBe('Offer follow-up')
        ->and($imported->versions)->toHaveCount(1)
        ->and($imported->currentVersion->source)->toBe('upload')
        ->and($imported->workingRevision->seq)->toBe(1)
        ->and($imported->workingRevision->content)->toBe($imported->currentVersion->content);
});

it('stores nothing for an invalid file', function () {
    $result = app(ProcessImporter::class)->import(
        file_get_contents(base_path('docs/examples/unknown-next.yaml')),
        'unknown-next.yaml',
    );

    expect($result)->toBeInstanceOf(CheckResult::class)
        ->and(Process::count())->toBe(0);
});
