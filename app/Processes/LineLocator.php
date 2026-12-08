<?php

namespace App\Processes;

final class LineLocator
{
    /** @var list<string> */
    private array $lines;

    public function __construct(
        private string $content,
        private ProcessFormat $format,
    ) {
        $this->content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $split = preg_split('/\r\n|\n|\r/', $this->content);
        $this->lines = $split === false ? [] : $split;
    }

    public function lineFor(string $path): ?int
    {
        if ($path === '') {
            return null;
        }

        $segments = explode('.', $path);

        return $this->format === ProcessFormat::Yaml
            ? $this->yaml($segments)
            : $this->json($segments);
    }

    /**
     * @param  list<string>  $segments
     */
    private function yaml(array $segments): ?int
    {
        $currentLine = 0;
        $parentIndent = -1;
        $matched = null;

        foreach ($segments as $segment) {
            $found = ctype_digit($segment)
                ? $this->yamlListItem($currentLine, $parentIndent, (int) $segment)
                : $this->yamlKey($currentLine, $parentIndent, $segment);

            if ($found === null) {
                return $matched;
            }

            $matched = $found;
            $currentLine = $found;
            $parentIndent = $this->indent($this->lines[$found - 1]);
        }

        return $matched;
    }

    private function yamlKey(int $afterLine, int $parentIndent, string $key): ?int
    {
        $count = count($this->lines);

        for ($line = $afterLine + 1; $line <= $count; $line++) {
            $text = $this->lines[$line - 1];

            if (trim($text) === '') {
                continue;
            }

            $indent = $this->indent($text);

            if ($indent <= $parentIndent) {
                return null;
            }

            $trimmed = ltrim($text);

            if (str_starts_with($trimmed, '#')) {
                continue;
            }

            if (
                str_starts_with($trimmed, $key.':')
                || str_starts_with($trimmed, "'{$key}':")
                || str_starts_with($trimmed, "\"{$key}\":")
            ) {
                return $line;
            }
        }

        return null;
    }

    private function yamlListItem(int $afterLine, int $parentIndent, int $index): ?int
    {
        $count = count($this->lines);
        $seen = 0;
        $listIndent = null;

        for ($line = $afterLine + 1; $line <= $count; $line++) {
            $text = $this->lines[$line - 1];

            if (trim($text) === '') {
                continue;
            }

            $indent = $this->indent($text);

            if ($indent <= $parentIndent) {
                return null;
            }

            $trimmed = ltrim($text);

            if (! str_starts_with($trimmed, '- ')) {
                continue;
            }

            $listIndent ??= $indent;

            if ($indent < $listIndent) {
                return null;
            }

            if ($indent !== $listIndent) {
                continue;
            }

            if ($seen === $index) {
                return $line;
            }

            $seen++;
        }

        return null;
    }

    private function indent(string $line): int
    {
        return strlen($line) - strlen(ltrim($line, ' '));
    }

    /**
     * @param  list<string>  $segments
     */
    private function json(array $segments): ?int
    {
        $start = 0;
        $end = strlen($this->content);
        $matched = null;

        foreach ($segments as $segment) {
            $hit = ctype_digit($segment)
                ? $this->jsonIndex($start, $end, (int) $segment)
                : $this->jsonKey($start, $end, $segment);

            if ($hit === null) {
                return $matched;
            }

            $matched = $hit['line'];
            $start = $hit['start'];
            $end = $hit['end'];
        }

        return $matched;
    }

    /**
     * @return array{line: int, start: int, end: int}|null
     */
    private function jsonKey(int $from, int $to, string $key): ?array
    {
        $i = $this->skipWs($from, $to);

        if ($i >= $to || $this->content[$i] !== '{') {
            return null;
        }

        $i++;

        while ($i < $to) {
            $i = $this->skipWs($i, $to);

            if ($i >= $to || $this->content[$i] === '}') {
                return null;
            }

            if ($this->content[$i] !== '"') {
                return null;
            }

            $line = $this->lineAt($i);
            $parsed = $this->readString($i, $to);
            $i = $this->skipWs($parsed['after'], $to);

            if ($i >= $to || $this->content[$i] !== ':') {
                return null;
            }

            $valueStart = $this->skipWs($i + 1, $to);
            $valueEnd = $this->valueEnd($valueStart, $to);

            if ($parsed['value'] === $key) {
                return ['line' => $line, 'start' => $valueStart, 'end' => $valueEnd];
            }

            $i = $this->skipWs($valueEnd, $to);

            if ($i < $to && $this->content[$i] === ',') {
                $i++;
            }
        }

        return null;
    }

    /**
     * @return array{line: int, start: int, end: int}|null
     */
    private function jsonIndex(int $from, int $to, int $index): ?array
    {
        $i = $this->skipWs($from, $to);

        if ($i >= $to || $this->content[$i] !== '[') {
            return null;
        }

        $i++;
        $seen = 0;

        while ($i < $to) {
            $i = $this->skipWs($i, $to);

            if ($i >= $to || $this->content[$i] === ']') {
                return null;
            }

            $valueEnd = $this->valueEnd($i, $to);

            if ($seen === $index) {
                return ['line' => $this->lineAt($i), 'start' => $i, 'end' => $valueEnd];
            }

            $seen++;
            $i = $this->skipWs($valueEnd, $to);

            if ($i < $to && $this->content[$i] === ',') {
                $i++;
            }
        }

        return null;
    }

    private function valueEnd(int $i, int $to): int
    {
        if ($i >= $to) {
            return $i;
        }

        return match ($this->content[$i]) {
            '{' => $this->skipContainer($i, $to, '{', '}'),
            '[' => $this->skipContainer($i, $to, '[', ']'),
            '"' => $this->readString($i, $to)['after'],
            default => $this->skipScalar($i, $to),
        };
    }

    private function skipScalar(int $i, int $to): int
    {
        while ($i < $to && ! in_array($this->content[$i], [',', '}', ']', "\n", "\r"], true)) {
            $i++;
        }

        return $i;
    }

    private function skipContainer(int $i, int $to, string $open, string $close): int
    {
        $depth = 0;
        $inString = false;
        $escape = false;

        for (; $i < $to; $i++) {
            $character = $this->content[$i];

            if ($inString) {
                if ($escape) {
                    $escape = false;
                } elseif ($character === '\\') {
                    $escape = true;
                } elseif ($character === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($character === '"') {
                $inString = true;

                continue;
            }

            if ($character === $open) {
                $depth++;
            } elseif ($character === $close) {
                $depth--;

                if ($depth === 0) {
                    return $i + 1;
                }
            }
        }

        return $to;
    }

    /**
     * @return array{value: string, after: int}
     */
    private function readString(int $i, int $to): array
    {
        $i++;
        $value = '';
        $escape = false;

        while ($i < $to) {
            $character = $this->content[$i];

            if ($escape) {
                $value .= $character;
                $escape = false;
            } elseif ($character === '\\') {
                $escape = true;
            } elseif ($character === '"') {
                return ['value' => $value, 'after' => $i + 1];
            } else {
                $value .= $character;
            }

            $i++;
        }

        return ['value' => $value, 'after' => $to];
    }

    private function skipWs(int $i, int $to): int
    {
        while ($i < $to && in_array($this->content[$i], [' ', "\t", "\n", "\r"], true)) {
            $i++;
        }

        return $i;
    }

    private function lineAt(int $offset): int
    {
        return substr_count(substr($this->content, 0, $offset), "\n") + 1;
    }
}
