<?php

use App\Processes\ProcessFormat;
use App\Processes\ProcessParser;
use Opis\JsonSchema\Helper;
use Opis\JsonSchema\Validator;

it('accepts the example process and rejects an unknown step type', function () {
    $schema = file_get_contents(base_path('docs/process.schema.json'));
    $validator = new Validator;

    $valid = (new ProcessParser)->parse(
        file_get_contents(base_path('docs/examples/offer-follow-up.yaml')),
        ProcessFormat::Yaml,
    );
    $invalid = (new ProcessParser)->parse(
        file_get_contents(base_path('docs/examples/unknown-type.yaml')),
        ProcessFormat::Yaml,
    );

    expect($validator->validate(Helper::toJSON($valid->data), $schema)->isValid())->toBeTrue()
        ->and($validator->validate(Helper::toJSON($invalid->data), $schema)->isValid())->toBeFalse();
});
