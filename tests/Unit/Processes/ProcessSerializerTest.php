<?php

use App\Processes\ProcessFormat;
use App\Processes\ProcessParser;
use App\Processes\ProcessSerializer;

it('round-trips the example through YAML and JSON', function (ProcessFormat $format) {
    $data = (new ProcessParser)->parse(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), ProcessFormat::Yaml)->data;
    $text = (new ProcessSerializer)->serialize($data, $format);
    expect((new ProcessParser)->parse($text, $format)->data)->toEqual($data);
})->with([ProcessFormat::Yaml, ProcessFormat::Json]);

it('keeps Polish text unescaped', function (ProcessFormat $format) {
    $data = ['version' => 1, 'name' => 'Oferta – Łódź', 'start' => 'a', 'steps' => [
        'a' => ['type' => 'condition', 'title' => 'Czy klient odpisał?', 'yes' => 'b', 'no' => 'b'],
        'b' => ['type' => 'end', 'title' => 'Koniec'],
    ]];
    $text = (new ProcessSerializer)->serialize($data, $format);
    expect($text)->toContain('Czy klient odpisał?')->toContain('Łódź')->not->toContain('\u0142');
    expect((new ProcessParser)->parse($text, $format)->data)->toEqual($data);
})->with([ProcessFormat::Yaml, ProcessFormat::Json]);

it('writes fields in a stable order', function () {
    $text = (new ProcessSerializer)->serialize(['steps' => ['a' => ['next' => 'b', 'title' => 'T', 'type' => 'action']], 'start' => 'a', 'name' => 'N', 'version' => 1], ProcessFormat::Yaml);
    expect($text)->toStartWith("version: 1\nname: 'N'\nstart: a\nsteps:\n  a:\n    type: action\n    title: T\n    next: b\n");
});
