<?php

use App\Processes\ProcessValidator;

function validateProcess(array $data): array
{
    return array_map(
        fn ($error) => $error->message,
        (new ProcessValidator)->validate($data),
    );
}

it('rejects numeric step keys and more than 200 steps', function () {
    $steps = [];

    foreach (range(1, 201) as $index) {
        $steps['step_'.$index] = ['type' => 'end', 'title' => 'Done'];
    }

    $steps['1'] = ['type' => 'end', 'title' => 'Done'];

    $messages = validateProcess([
        'version' => 1,
        'name' => 'N',
        'start' => 'step_1',
        'steps' => $steps,
    ]);

    expect($messages)->toContain("Step key '1' may only contain lowercase letters, digits and underscores.")
        ->toContain('A process can have at most 200 steps; this one has 202.');
});

it('reports the remaining field rules', function (array $data, string $message) {
    expect(validateProcess($data))->toContain($message);
})->with([
    'unknown channel' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'action', 'title' => 'T', 'channel' => 'fax', 'next' => 'b'],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Step 'a' has unknown channel 'fax'. Use one of: email, phone, sms, meeting.",
    ],
    'end with a link' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'end', 'title' => 'Done', 'next' => 'a'],
        ]],
        "End step 'a' cannot have 'next'.",
    ],
    'condition with next' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'condition', 'title' => 'T', 'yes' => 'b', 'no' => 'b', 'next' => 'b'],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Condition step 'a' cannot have 'next'.",
    ],
    'condition with cases' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'condition', 'title' => 'T', 'yes' => 'b', 'no' => 'b', 'cases' => [['when' => 'X', 'next' => 'b']]],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Condition step 'a' cannot have 'cases'.",
    ],
    'switch with next' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'switch', 'title' => 'T', 'next' => 'b', 'cases' => [['when' => 'X', 'next' => 'b'], ['when' => 'Y', 'next' => 'b']]],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Switch step 'a' cannot have 'next'.",
    ],
    'switch with yes' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'switch', 'title' => 'T', 'yes' => 'b', 'cases' => [['when' => 'X', 'next' => 'b'], ['when' => 'Y', 'next' => 'b']]],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Switch step 'a' cannot have 'yes'.",
    ],
    'action with no' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'action', 'title' => 'T', 'next' => 'b', 'no' => 'b'],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Action step 'a' cannot have 'no'.",
    ],
    'action with duration' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'action', 'title' => 'T', 'next' => 'b', 'duration' => '2 days'],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Action step 'a' cannot have 'duration'.",
    ],
    'wait with cases' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'wait', 'title' => 'T', 'duration' => '2 days', 'next' => 'b', 'cases' => [['when' => 'X', 'next' => 'b']]],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Wait step 'a' cannot have 'cases'.",
    ],
    'condition with a channel' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'condition', 'title' => 'T', 'yes' => 'b', 'no' => 'b', 'channel' => 'email'],
            'b' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Condition step 'a' cannot have 'channel'.",
    ],
    'end with a duration' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'end', 'title' => 'Done', 'duration' => '2 days'],
        ]],
        "End step 'a' cannot have 'duration'.",
    ],
    'unknown field' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'end', 'title' => 'Done', 'color' => 'red'],
        ]],
        "Step 'a' has unknown field 'color'.",
    ],
    'case without when' => [
        ['version' => 1, 'name' => 'N', 'start' => 'pick', 'steps' => [
            'pick' => ['type' => 'switch', 'title' => 'T', 'cases' => [
                ['next' => 'done'],
                ['when' => 'B', 'next' => 'done'],
            ]],
            'done' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Case 1 of step 'pick' has no 'when' text.",
    ],
    'missing title' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'end'],
        ]],
        "Step 'a' has no 'title'.",
    ],
    'unsupported version' => [
        ['version' => 2, 'name' => 'N', 'start' => 'a', 'steps' => [
            'a' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Unsupported version '2'. Use version: 1.",
    ],
    'unknown root field' => [
        ['version' => 1, 'name' => 'N', 'start' => 'a', 'owner' => 'me', 'steps' => [
            'a' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "The field 'owner' is not part of the format.",
    ],
    'root is not a map' => [
        ['version', 'name'],
        'The file must describe one process (a map with version, name, start and steps).',
    ],
    'missing duration' => [
        ['version' => 1, 'name' => 'N', 'start' => 'wait', 'steps' => [
            'wait' => ['type' => 'wait', 'title' => 'Wait', 'next' => 'done'],
            'done' => ['type' => 'end', 'title' => 'Done'],
        ]],
        "Step 'wait' needs a 'duration' like '5 days'.",
    ],
]);
