<?php

use App\Processes\LineLocator;
use App\Processes\ProcessFormat;

it('finds nested keys in YAML', function (string $path, ?int $line) {
    $locator = new LineLocator(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), ProcessFormat::Yaml);
    expect($locator->lineFor($path))->toBe($line);
})->with([
    ['start', 4],
    ['steps.replied', 19],
    ['steps.replied.yes', 22],
    ['steps.what_they_want.cases.1.next', 32],
    ['steps.replied.missing', 19],
    ['steps.follow_up.next', 40],
    ['', null],
]);

it('finds nested keys in JSON', function (string $path, ?int $line) {
    $locator = new LineLocator(file_get_contents(base_path('docs/examples/offer-follow-up.json')), ProcessFormat::Json);
    expect($locator->lineFor($path))->toBe($line);
})->with([
    ['start', 5],
    ['steps.replied', 19],
    ['steps.replied.yes', 22],
    ['steps.what_they_want.cases.1.next', 35],
    ['steps.replied.missing', 19],
    ['steps.follow_up.next', 47],
    ['', null],
]);
