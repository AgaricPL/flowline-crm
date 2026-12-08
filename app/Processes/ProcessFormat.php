<?php

namespace App\Processes;

enum ProcessFormat: string
{
    case Yaml = 'yaml';
    case Json = 'json';

    public static function fromFilename(string $name): ?self
    {
        return match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
            'yaml', 'yml' => self::Yaml,
            'json' => self::Json,
            default => null,
        };
    }
}
