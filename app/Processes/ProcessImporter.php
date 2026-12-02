<?php

namespace App\Processes;

use App\Models\Process;
use Illuminate\Support\Facades\DB;

final class ProcessImporter
{
    public function import(string $content, string $originalFilename): Process|CheckResult
    {
        $format = ProcessFormat::fromFilename($originalFilename) ?? ProcessFormat::Yaml;
        $check = (new ProcessChecker)->check($content, $format);

        if (! $check->isValid() || ! is_array($check->data)) {
            return $check;
        }

        return DB::transaction(function () use ($content, $originalFilename, $format, $check): Process {
            $process = Process::query()->create([
                'name' => (string) $check->data['name'],
                'original_format' => $format,
            ]);

            $version = $process->versions()->create([
                'version' => 1,
                'source' => 'upload',
                'original_filename' => $originalFilename,
                'content' => $content,
                'checksum' => hash('sha256', $content),
            ]);

            $revision = $process->revisions()->create([
                'seq' => 1,
                'content' => $content,
                'is_valid' => true,
                'origin' => 'upload',
            ]);

            $process->update([
                'current_version_id' => $version->id,
                'working_revision_id' => $revision->id,
            ]);

            return $process->fresh()->load(['versions', 'currentVersion', 'workingRevision']);
        });
    }
}
