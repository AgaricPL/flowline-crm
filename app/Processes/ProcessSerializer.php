<?php

namespace App\Processes;

use Symfony\Component\Yaml\Yaml;

final class ProcessSerializer
{
    public function serialize(array $data, ProcessFormat $format): string
    {
        $ordered = $this->document($data);

        if ($format === ProcessFormat::Json) {
            return json_encode($ordered, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
        }

        return Yaml::dump($ordered, 10, 2, Yaml::DUMP_COMPACT_NESTED_MAPPING | Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function document(array $data): array
    {
        $steps = [];

        foreach ($data['steps'] ?? [] as $key => $step) {
            $steps[(string) $key] = is_array($step) ? $this->order($step, ['type', 'title', 'description', 'channel', 'duration', 'next', 'yes', 'no', 'cases'], function (string $field, mixed $value): mixed {
                if ($field === 'cases' && is_array($value)) {
                    return array_map(fn (mixed $case): mixed => is_array($case)
                        ? $this->order($case, ['when', 'next'])
                        : $case, $value);
                }

                return $value;
            }) : $step;
        }

        $data['steps'] = $steps;

        return $this->order($data, ['version', 'name', 'description', 'start', 'steps']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $preferred
     * @return array<string, mixed>
     */
    private function order(array $data, array $preferred, ?callable $transform = null): array
    {
        $ordered = [];

        $write = function (string $key, mixed $value) use (&$ordered, $transform): void {
            if ($value === null || ($key === 'cases' && $value === [])) {
                return;
            }

            $ordered[$key] = $transform === null ? $value : $transform($key, $value);
        };

        foreach ($preferred as $key) {
            if (array_key_exists($key, $data)) {
                $write($key, $data[$key]);
            }
        }

        foreach ($data as $key => $value) {
            $key = (string) $key;

            if (! array_key_exists($key, $ordered)) {
                $write($key, $value);
            }
        }

        return $ordered;
    }
}
