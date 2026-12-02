<?php

namespace App\Processes;

final class ProcessValidator
{
    private ?LineLocator $locator = null;

    /**
     * @return array<int, ValidationError>
     */
    public function validate(mixed $data, ?LineLocator $locator = null): array
    {
        $this->locator = $locator;

        if (! is_array($data) || array_is_list($data)) {
            return [$this->error('', 'The file must describe one process (a map with version, name, start and steps).')];
        }

        $errors = [];

        foreach ($data as $field => $value) {
            if (! in_array((string) $field, ['version', 'name', 'description', 'start', 'steps'], true)) {
                $errors[] = $this->error((string) $field, "The field '{$field}' is not part of the format.");
            }
        }

        if (! array_key_exists('version', $data)) {
            $errors[] = $this->error('version', "The field 'version' is required.");
        } elseif ($data['version'] !== 1) {
            $shown = is_scalar($data['version']) ? (string) $data['version'] : 'invalid';
            $errors[] = $this->error('version', "Unsupported version '{$shown}'. Use version: 1.");
        }

        if (! is_string($data['name'] ?? null) || trim($data['name']) === '') {
            $errors[] = $this->error('name', "The field 'name' is required.");
        }

        $steps = $this->steps($data['steps'] ?? null);

        if ($steps === null) {
            $errors[] = $this->error('steps', "The process needs at least one step under 'steps'.");
        } elseif (count($steps) > 200) {
            $errors[] = $this->error('steps', 'A process can have at most 200 steps; this one has '.count($steps).'.');
        }

        $start = $data['start'] ?? null;

        if (! is_string($start) || $start === '') {
            $errors[] = $this->error('start', "The field 'start' is required.");
        } elseif ($steps !== null && ! array_key_exists($start, $steps)) {
            $errors[] = $this->error('start', "'start' points to unknown step '{$start}'.");
        }

        if ($steps !== null) {
            foreach ($steps as $key => $step) {
                array_push($errors, ...$this->step($key, $step, $steps));
            }

            if (is_string($start) && array_key_exists($start, $steps)) {
                array_push($errors, ...$this->reachability($start, $steps));
            }
        }

        usort($errors, function (ValidationError $left, ValidationError $right): int {
            return [($left->line ?? PHP_INT_MIN), $left->path] <=> [($right->line ?? PHP_INT_MIN), $right->path];
        });

        return $errors;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function steps(mixed $steps): ?array
    {
        if (! is_array($steps) || array_is_list($steps) || $steps === []) {
            return null;
        }

        $normalized = [];

        foreach ($steps as $key => $step) {
            $normalized[(string) $key] = $step;
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $steps
     * @return array<int, ValidationError>
     */
    private function step(string $key, mixed $step, array $steps): array
    {
        $errors = [];
        $path = "steps.{$key}";

        if (! preg_match('/^[a-z0-9_]+$/', $key) || preg_match('/^\d+$/', $key)) {
            $errors[] = $this->error($path, "Step key '{$key}' may only contain lowercase letters, digits and underscores.");
        }

        if (! is_array($step) || array_is_list($step)) {
            $errors[] = $this->error($path, "Step '{$key}' must be a map of fields.");

            return $errors;
        }

        foreach ($step as $field => $value) {
            if (! in_array((string) $field, ['type', 'title', 'channel', 'next', 'yes', 'no', 'cases', 'duration', 'description'], true)) {
                $errors[] = $this->error("{$path}.{$field}", "Step '{$key}' has unknown field '{$field}'.");
            }
        }

        if (array_key_exists('channel', $step) && ! in_array($step['channel'], ['email', 'phone', 'sms', 'meeting'], true)) {
            $channel = is_scalar($step['channel']) ? (string) $step['channel'] : 'invalid';
            $errors[] = $this->error("{$path}.channel", "Step '{$key}' has unknown channel '{$channel}'. Use one of: email, phone, sms, meeting.");
        }

        if (! is_string($step['title'] ?? null) || trim($step['title']) === '') {
            $errors[] = $this->error($path, "Step '{$key}' has no 'title'.");
        }

        $type = is_string($step['type'] ?? null) ? StepType::tryFrom($step['type']) : null;

        if (! array_key_exists('type', $step) || $step['type'] === '' || $step['type'] === null) {
            $errors[] = $this->error($path, "Step '{$key}' has no 'type'.");

            return $errors;
        }

        if ($type === null) {
            $shown = is_scalar($step['type']) ? (string) $step['type'] : 'invalid';
            $errors[] = $this->error("{$path}.type", "Step '{$key}' has unknown type '{$shown}'. Use one of: action, condition, switch, wait, end.");

            return $errors;
        }

        $allowed = match ($type) {
            StepType::Action => ['next', 'channel'],
            StepType::Condition => ['yes', 'no'],
            StepType::SwitchStep => ['cases'],
            StepType::Wait => ['next', 'duration'],
            StepType::End => [],
        };

        foreach (array_diff(['next', 'yes', 'no', 'cases', 'duration', 'channel'], $allowed) as $field) {
            if ($this->present($step[$field] ?? null)) {
                $label = ucfirst($type->value);
                $errors[] = $this->error("{$path}.{$field}", "{$label} step '{$key}' cannot have '{$field}'.");
            }
        }

        if ($type === StepType::End) {
            return $errors;
        }

        if ($type === StepType::Action || $type === StepType::Wait) {
            array_push($errors, ...$this->link($key, $step, 'next', $steps));
        }

        if ($type === StepType::Wait) {
            array_push($errors, ...$this->duration($key, $step));
        }

        if ($type === StepType::Condition) {
            foreach (['yes', 'no'] as $field) {
                if (! is_string($step[$field] ?? null) || $step[$field] === '') {
                    $errors[] = $this->error($path, "Condition step '{$key}' needs both 'yes' and 'no' branches; '{$field}' is missing.");
                } elseif (! array_key_exists($step[$field], $steps)) {
                    $errors[] = $this->error("{$path}.{$field}", "Step '{$key}' points to unknown step '{$step[$field]}'.");
                }
            }
        }

        if ($type === StepType::SwitchStep) {
            array_push($errors, ...$this->cases($key, $step, $steps));
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $steps
     * @return array<int, ValidationError>
     */
    private function link(string $key, array $step, string $field, array $steps): array
    {
        $target = $step[$field] ?? null;

        if (! is_string($target) || $target === '') {
            return [$this->error("steps.{$key}", "Step '{$key}' needs a '{$field}' field.")];
        }

        if (! array_key_exists($target, $steps)) {
            return [$this->error("steps.{$key}.{$field}", "Step '{$key}' points to unknown step '{$target}'.")];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $step
     * @return array<int, ValidationError>
     */
    private function duration(string $key, array $step): array
    {
        $duration = $step['duration'] ?? null;

        if (! is_string($duration) || trim($duration) === '') {
            return [$this->error("steps.{$key}", "Step '{$key}' needs a 'duration' like '5 days'.")];
        }

        if (! preg_match('/^\d+ (minutes|minute|hours|hour|days|day|weeks|week)$/', $duration)) {
            return [$this->error("steps.{$key}.duration", "Step '{$key}' has duration '{$duration}'; write it like '5 days' or '2 hours'.")];
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $steps
     * @return array<int, ValidationError>
     */
    private function cases(string $key, array $step, array $steps): array
    {
        $cases = $step['cases'] ?? null;
        $list = is_array($cases) && array_is_list($cases) ? $cases : [];
        $errors = [];

        if (count($list) < 2) {
            $errors[] = $this->error("steps.{$key}.cases", "Switch step '{$key}' needs at least two cases; it has ".count($list).'.');
        }

        foreach ($list as $index => $case) {
            $number = $index + 1;
            $casePath = "steps.{$key}.cases.{$index}";

            if (! is_array($case) || array_is_list($case)) {
                $errors[] = $this->error($casePath, "Case {$number} of step '{$key}' has no 'when' text.");
                $errors[] = $this->error($casePath, "Case {$number} of step '{$key}' needs a 'next' step.");

                continue;
            }

            if (! is_string($case['when'] ?? null) || trim($case['when']) === '') {
                $errors[] = $this->error($casePath, "Case {$number} of step '{$key}' has no 'when' text.");
            }

            $next = $case['next'] ?? null;

            if (! is_string($next) || $next === '') {
                $errors[] = $this->error($casePath, "Case {$number} of step '{$key}' needs a 'next' step.");
            } elseif (! array_key_exists($next, $steps)) {
                $errors[] = $this->error("{$casePath}.next", "Case {$number} of step '{$key}' points to unknown step '{$next}'.");
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $steps
     * @return array<int, ValidationError>
     */
    private function reachability(string $start, array $steps): array
    {
        $seen = [];
        $queue = [$start];

        while ($queue !== []) {
            $key = array_shift($queue);

            if (isset($seen[$key]) || ! isset($steps[$key]) || ! is_array($steps[$key]) || array_is_list($steps[$key])) {
                if (isset($steps[$key]) && is_array($steps[$key]) && ! array_is_list($steps[$key])) {
                    $seen[$key] = true;
                }

                continue;
            }

            $seen[$key] = true;

            foreach ($this->targets($steps[$key]) as $target) {
                if (isset($steps[$target]) && ! isset($seen[$target])) {
                    $queue[] = $target;
                }
            }
        }

        $errors = [];

        foreach ($steps as $key => $step) {
            if (! isset($seen[$key])) {
                $errors[] = $this->error("steps.{$key}", "Step '{$key}' is never reached from 'start'.", 'warning');
            }
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $step
     * @return array<int, string>
     */
    private function targets(array $step): array
    {
        $targets = [];

        foreach (['next', 'yes', 'no'] as $field) {
            if (is_string($step[$field] ?? null) && $step[$field] !== '') {
                $targets[] = $step[$field];
            }
        }

        if (is_array($step['cases'] ?? null)) {
            foreach ($step['cases'] as $case) {
                if (is_array($case) && is_string($case['next'] ?? null) && $case['next'] !== '') {
                    $targets[] = $case['next'];
                }
            }
        }

        return $targets;
    }

    private function present(mixed $value): bool
    {
        if ($value === null || $value === '' || $value === []) {
            return false;
        }

        return true;
    }

    private function error(string $path, string $message, string $severity = 'error'): ValidationError
    {
        return new ValidationError($path, $message, $this->locator?->lineFor($path), $severity);
    }
}
