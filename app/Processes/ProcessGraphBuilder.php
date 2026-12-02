<?php

namespace App\Processes;

final class ProcessGraphBuilder
{
    /**
     * @param  array<string, mixed>|null  $layout
     * @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, mixed>>}|null
     */
    public function build(CheckResult $check, ?array $layout = null): ?array
    {
        if (! $check->isDrawable() || ! is_array($check->data)) {
            return null;
        }

        $steps = $check->data['steps'];
        $known = [];

        foreach ($steps as $key => $raw) {
            $known[(string) $key] = true;
        }

        $nodes = [];
        $edges = [];
        $missing = [];
        $start = is_string($check->data['start'] ?? null) ? $check->data['start'] : null;

        foreach ($steps as $key => $raw) {
            $key = (string) $key;
            $step = ProcessStep::fromArray($key, $raw);
            $nodes[] = [
                'id' => $step->blockId(),
                'title' => $step->blockTitle(),
                'subtitle' => $step->blockSubtitle(),
                'icon' => $step->blockIcon(),
                'date' => $step->blockDate()?->toIso8601String(),
                'variant' => $step->blockVariant()->value,
                'key' => $key,
                'type' => $step->type?->value,
                'errors' => $this->errorsFor($check, $key),
                'ghost' => false,
                'is_start' => $key === $start,
                'position' => $layout[$key] ?? null,
            ];

            foreach ($step->blockEdges() as $edge) {
                $targetKey = substr($edge->target, strlen('step-'));
                $broken = ! isset($known[$targetKey]);
                $target = $broken ? 'missing-'.$targetKey : $edge->target;

                if ($broken) {
                    $missing[$targetKey] = true;
                }

                $edges[] = [
                    'id' => $edge->source.'->'.$target.':'.$edge->label,
                    'source' => $edge->source,
                    'target' => $target,
                    'label' => $edge->label,
                    'broken' => $broken,
                ];
            }
        }

        foreach (array_keys($missing) as $target) {
            $nodes[] = [
                'id' => 'missing-'.$target,
                'title' => 'missing: '.$target,
                'subtitle' => null,
                'icon' => 'unknown',
                'date' => null,
                'variant' => 'light',
                'key' => $target,
                'type' => null,
                'errors' => [],
                'ghost' => true,
                'is_start' => false,
                'position' => null,
            ];
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * @return list<string>
     */
    private function errorsFor(CheckResult $check, string $key): array
    {
        $prefix = "steps.{$key}";
        $messages = [];

        foreach ($check->errors as $error) {
            if ($error->severity !== 'error') {
                continue;
            }

            if ($error->path === $prefix || str_starts_with($error->path, $prefix.'.')) {
                $messages[] = $error->message;
            }
        }

        return $messages;
    }
}
