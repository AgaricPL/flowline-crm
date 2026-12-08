<?php

namespace App\Processes;

use App\Models\Process;
use Illuminate\Support\Facades\DB;

final class WorkingCopy
{
    public function state(Process $process): EditorState
    {
        $process = $process->fresh(['workingRevision', 'currentVersion']);

        return new EditorState($process, $process->workingRevision);
    }

    public function edit(Process $process, string $content, int $baseRevisionId): EditorState
    {
        return DB::transaction(function () use ($process, $content, $baseRevisionId): EditorState {
            $process = $this->lock($process);
            $this->guard($process, $baseRevisionId);

            if ($process->workingRevision->content === $content) {
                return $this->state($process);
            }

            $this->dropTail($process);
            $this->append($process, $content, 'text');
            $this->prune($process);

            return $this->state($process);
        });
    }

    /**
     * @param  array<string, mixed>  $document
     */
    public function editDocument(Process $process, array $document, int $baseRevisionId): EditorState
    {
        return DB::transaction(function () use ($process, $document, $baseRevisionId): EditorState {
            $process = $this->lock($process);
            $this->guard($process, $baseRevisionId);
            $content = (new ProcessSerializer)->serialize($document, $process->original_format);

            if ($process->workingRevision->content === $content) {
                return $this->state($process);
            }

            $this->dropTail($process);
            $this->append($process, $content, 'diagram');
            $this->prune($process);

            return $this->state($process);
        });
    }

    public function undo(Process $process, int $baseRevisionId): EditorState
    {
        return $this->move($process, $baseRevisionId, previous: true);
    }

    public function redo(Process $process, int $baseRevisionId): EditorState
    {
        return $this->move($process, $baseRevisionId, previous: false);
    }

    public function reset(Process $process, int $baseRevisionId): EditorState
    {
        return DB::transaction(function () use ($process, $baseRevisionId): EditorState {
            $process = $this->lock($process);
            $this->guard($process, $baseRevisionId);
            $this->dropTail($process);
            $this->append($process, $process->currentVersion->content, 'reset');
            $this->prune($process);

            return $this->state($process);
        });
    }

    /**
     * @param  array<string, mixed>|null  $positions
     */
    public function saveLayout(Process $process, ?array $positions): void
    {
        DB::transaction(function () use ($process, $positions): void {
            $this->lock($process)->update(['layout' => $positions]);
        });
    }

    private function move(Process $process, int $baseRevisionId, bool $previous): EditorState
    {
        return DB::transaction(function () use ($process, $baseRevisionId, $previous): EditorState {
            $process = $this->lock($process);
            $this->guard($process, $baseRevisionId);
            $current = $process->workingRevision->seq;

            $revision = $previous
                ? $process->revisions()->where('seq', '<', $current)->orderByDesc('seq')->first()
                : $process->revisions()->where('seq', '>', $current)->orderBy('seq')->first();

            if ($revision === null) {
                throw new NothingToUndoException($previous ? 'Nothing to undo.' : 'Nothing to redo.');
            }

            $process->update(['working_revision_id' => $revision->id]);

            return $this->state($process);
        });
    }

    private function lock(Process $process): Process
    {
        return Process::query()->whereKey($process->id)->lockForUpdate()->firstOrFail();
    }

    private function guard(Process $process, int $baseRevisionId): void
    {
        if ($process->working_revision_id !== $baseRevisionId) {
            throw new StaleRevisionException;
        }
    }

    private function dropTail(Process $process): void
    {
        $process->revisions()->where('seq', '>', $process->workingRevision->seq)->delete();
    }

    private function append(Process $process, string $content, string $origin): void
    {
        $check = (new ProcessChecker)->check($content, $process->original_format);
        $seq = ((int) $process->revisions()->max('seq')) + 1;

        $revision = $process->revisions()->create([
            'seq' => $seq,
            'content' => $content,
            'is_valid' => $check->isValid(),
            'origin' => $origin,
        ]);

        $process->update(['working_revision_id' => $revision->id]);
        $process->setRelation('workingRevision', $revision);
    }

    private function prune(Process $process): void
    {
        $kept = $process->revisions()->orderByDesc('seq')->limit(500)->pluck('seq');

        if ($kept->count() < 500) {
            return;
        }

        $process->revisions()->where('seq', '<', $kept->min())->delete();
    }
}
