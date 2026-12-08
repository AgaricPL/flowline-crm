<?php

use App\Processes\CheckResult;
use App\Processes\ProcessChecker;
use App\Processes\ProcessFormat;

function checkExample(string $file): CheckResult
{
    return (new ProcessChecker)->check(file_get_contents(base_path("docs/examples/{$file}")), ProcessFormat::fromFilename($file));
}

it('accepts the valid examples', function (string $file) {
    $r = checkExample($file);
    expect($r->isValid())->toBeTrue()->and($r->errors)->toBe([]);
})->with(['offer-follow-up.yaml', 'offer-follow-up.json']);

it('reports each invalid example with its line', function (string $file, string $message, ?int $line) {
    $r = checkExample($file);
    expect($r->isValid())->toBeFalse();
    expect(collect($r->errors)->first(fn ($e) => $e->message === $message)?->line)->toBe($line);
})->with([
    ['missing-start.yaml', "The field 'start' is required.", null],
    ['unknown-next.yaml', "Step 'first' points to unknown step 'call_back'.", 8],
    ['condition-missing-no.yaml', "Condition step 'ask' needs both 'yes' and 'no' branches; 'no' is missing.", 5],
    ['switch-one-case.yaml', "Switch step 'pick' needs at least two cases; it has 1.", 8],
    ['unknown-type.yaml', "Step 'first' has unknown type 'email'. Use one of: action, condition, switch, wait, end.", 6],
    ['bad-duration.yaml', "Step 'wait' has duration 'soon'; write it like '5 days' or '2 hours'.", 8],
]);

it('passes syntax errors through with their line', function () {
    expect(checkExample('invalid-syntax.yaml')->errors[0]->line)->toBe(7);
});

it('warns about an unreachable step without failing the warning itself', function () {
    $r = checkExample('unknown-next.yaml');
    $warning = collect($r->errors)->firstWhere('severity', 'warning');
    expect($warning->message)->toBe("Step 'done' is never reached from 'start'.")->and($warning->line)->toBe(9);
});

it('accepts a process with a loop', function () {
    $yaml = <<<'YAML'
version: 1
name: "Loop"
start: wait_reply
steps:
  wait_reply:
    type: wait
    title: "Wait for a reply"
    duration: "2 days"
    next: replied
  replied:
    type: condition
    title: "Did the customer reply?"
    yes: done
    no: wait_reply
  done:
    type: end
    title: "Done"
YAML;
    expect((new ProcessChecker)->check($yaml, ProcessFormat::Yaml)->isValid())->toBeTrue();
});

it('is drawable while links are broken but not when steps are missing', function () {
    expect(checkExample('unknown-next.yaml')->isDrawable())->toBeTrue()
        ->and(checkExample('missing-start.yaml')->isDrawable())->toBeTrue()
        ->and((new ProcessChecker)->check("version: 1\nname: x\n", ProcessFormat::Yaml)->isDrawable())->toBeFalse();
});
