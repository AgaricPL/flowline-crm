<?php

use App\Processes\LineLocator;
use App\Processes\ProcessFormat;
use App\Processes\ProcessParser;

it('parses the valid examples to the same data', function () {
    $yaml = (new ProcessParser)->parse(file_get_contents(base_path('docs/examples/offer-follow-up.yaml')), ProcessFormat::Yaml);
    $json = (new ProcessParser)->parse(file_get_contents(base_path('docs/examples/offer-follow-up.json')), ProcessFormat::Json);
    expect($yaml->parsed())->toBeTrue()->and($yaml->data)->toEqual($json->data)
        ->and($yaml->data['steps'])->toHaveCount(9);
});

it('reports the line of a YAML indentation error', function () {
    $r = (new ProcessParser)->parse(file_get_contents(base_path('docs/examples/invalid-syntax.yaml')), ProcessFormat::Yaml);
    expect($r->errors[0]->line)->toBe(7)
        ->and($r->errors[0]->message)->toStartWith('YAML syntax error: Indentation problem');
});

it('reports the line of a JSON trailing comma', function () {
    $r = (new ProcessParser)->parse(file_get_contents(base_path('docs/examples/invalid-syntax.json')), ProcessFormat::Json);
    expect($r->errors[0]->line)->toBe(6)
        ->and($r->errors[0]->message)->toBe('JSON syntax error: It appears you have an extra trailing comma');
});

it('never reports a line past the end of the file', function () {
    $r = (new ProcessParser)->parse("version: 1\nname: \"Unclosed\n", ProcessFormat::Yaml);
    expect($r->errors[0]->line)->toBeLessThanOrEqual(2);
});

it('handles a BOM and CRLF line endings', function () {
    $content = "\xEF\xBB\xBF".str_replace("\n", "\r\n", file_get_contents(base_path('docs/examples/invalid-syntax.yaml')));
    expect((new ProcessParser)->parse($content, ProcessFormat::Yaml)->errors[0]->line)->toBe(7);
});

it('reports duplicate keys with a line', function (ProcessFormat $format, string $content, int $line) {
    $r = (new ProcessParser)->parse($content, $format);
    expect($r->parsed())->toBeFalse()->and($r->errors[0]->line)->toBe($line);
})->with([
    'yaml' => [ProcessFormat::Yaml, "version: 1\nname: a\nname: b\n", 3],
    'json' => [ProcessFormat::Json, "{\n  \"name\": \"a\",\n  \"name\": \"b\"\n}\n", 3],
]);

it('reports an empty file', function () {
    expect((new ProcessParser)->parse("  \n", ProcessFormat::Yaml)->errors[0]->message)->toBe('The file is empty.');
});
