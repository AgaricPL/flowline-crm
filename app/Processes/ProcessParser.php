<?php

namespace App\Processes;

use Seld\JsonLint\JsonParser;
use Seld\JsonLint\ParsingException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Throwable;

final class ProcessParser
{
    public function parse(string $content, ProcessFormat $format): ParseResult
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        if (trim($content) === '') {
            return new ParseResult(null, [
                new ValidationError('', 'The file is empty.'),
            ]);
        }

        try {
            $data = $format === ProcessFormat::Yaml
                ? Yaml::parse($content)
                : $this->parseJson($content);
        } catch (ParseException $exception) {
            return $this->syntax($content, 'YAML syntax error: '.$this->yamlMessage($exception), $exception->getParsedLine());
        } catch (ParsingException $exception) {
            return $this->syntax($content, 'JSON syntax error: '.$this->jsonMessage($exception), $exception->getDetails()['line'] ?? null);
        } catch (Throwable $exception) {
            return $this->syntax($content, 'JSON syntax error: '.$exception->getMessage(), null);
        }

        return new ParseResult($data, []);
    }

    private function parseJson(string $content): mixed
    {
        $failure = (new JsonParser)->lint($content, JsonParser::DETECT_KEY_CONFLICTS);

        if ($failure instanceof ParsingException) {
            throw $failure;
        }

        try {
            return json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw $exception;
        }
    }

    private function syntax(string $content, string $message, ?int $line): ParseResult
    {
        if ($line !== null) {
            $line = min($line, $this->lineCount($content));
        }

        return new ParseResult(null, [
            new ValidationError('', $message, $line),
        ]);
    }

    private function yamlMessage(ParseException $exception): string
    {
        $message = preg_replace('/\s+at line \d+\s+\(near .*\)\s*$/s', '', $exception->getMessage()) ?? $exception->getMessage();

        return rtrim($message, '.');
    }

    private function jsonMessage(ParsingException $exception): string
    {
    $lines = preg_split('/\r\n|\n|\r/', trim($exception->getMessage())) ?: [];
    $last = (string) end($lines);
    $separator = strrpos($last, ' - ');

    if ($separator !== false) {
        return trim(substr($last, $separator + 3));
    }

    return $last;
    }

    private function lineCount(string $content): int
    {
        if ($content === '') {
            return 1;
        }

        $count = substr_count($content, "\n");

        return str_ends_with($content, "\n") ? max(1, $count) : $count + 1;
    }
}
