<?php

namespace App\Processes;

use App\Models\Process;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ProcessImporter
{
    public function import(string $content, string $originalFilename): Process|CheckResult
    {
        $format = ProcessFormat::fromFilename($originalFilename) ?? ProcessFormat::Yaml;
        $check = (new ProcessChecker)->check($content, $format);

        if (! $check->isValid() || ! is_array($check->data)) {
            return $check;
        }

        return $this->persist($content, $format, $check->data, 'upload', $originalFilename, 'upload');
    }

    public function createBlank(): Process
    {
        $content = <<<'YAML'
version: 1
name: New diagram
start: start
steps:
  start:
    type: end
    title: Start

YAML;
        $format = ProcessFormat::Yaml;
        $check = (new ProcessChecker)->check($content, $format);

        if (! $check->isValid() || ! is_array($check->data)) {
            throw new RuntimeException('The blank process template is invalid.');
        }

        return $this->persist($content, $format, $check->data, 'created', null, 'create');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(
        string $content,
        ProcessFormat $format,
        array $data,
        string $source,
        ?string $originalFilename,
        string $origin,
    ): Process {
        return DB::transaction(function () use ($content, $format, $data, $source, $originalFilename, $origin): Process {
            $process = Process::query()->create([
                'name' => (string) $data['name'],
                'original_format' => $format,
            ]);

            $version = $process->versions()->create([
                'version' => 1,
                'source' => $source,
                'original_filename' => $originalFilename,
                'content' => $content,
                'checksum' => hash('sha256', $content),
            ]);

            $revision = $process->revisions()->create([
                'seq' => 1,
                'content' => $content,
                'is_valid' => true,
                'origin' => $origin,
            ]);

            $process->update([
                'current_version_id' => $version->id,
                'working_revision_id' => $revision->id,
            ]);

            return $process->fresh()->load(['versions', 'currentVersion', 'workingRevision']);
        });
    }
}
