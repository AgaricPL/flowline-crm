<?php

namespace App\Processes;

use App\Models\Process;
use App\Models\ProcessRevision;

final readonly class EditorState
{
    public function __construct(
        public Process $process,
        public ProcessRevision $revision,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $check = (new ProcessChecker)->check($this->revision->content, $this->process->original_format);

        return [
            'process' => [
                'id' => $this->process->id,
                'name' => $this->process->name,
                'format' => $this->process->original_format->value,
            ],
            'revision' => [
                'id' => $this->revision->id,
                'seq' => $this->revision->seq,
            ],
            'content' => $this->revision->content,
            'document' => is_array($check->data) ? $check->data : null,
            'is_valid' => $check->isValid(),
            'is_drawable' => $check->isDrawable(),
            'errors' => $check->errorsArray(),
            'graph' => (new ProcessGraphBuilder)->build($check, $this->process->layout),
            'layout' => $this->process->layout,
            'can_undo' => $this->process->revisions()->where('seq', '<', $this->revision->seq)->exists(),
            'can_redo' => $this->process->revisions()->where('seq', '>', $this->revision->seq)->exists(),
            'original_filename' => $this->process->currentVersion?->original_filename,
        ];
    }
}
