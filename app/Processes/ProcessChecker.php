<?php

namespace App\Processes;

final class ProcessChecker
{
    public function check(string $content, ProcessFormat $format): CheckResult
    {
        $parsed = (new ProcessParser)->parse($content, $format);

        if (! $parsed->parsed()) {
            return new CheckResult($parsed->data, $parsed->errors);
        }

        return new CheckResult(
            $parsed->data,
            (new ProcessValidator)->validate($parsed->data, new LineLocator($content, $format)),
        );
    }
}
