<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLayoutRequest;
use App\Http\Requests\UpdateWorkingCopyRequest;
use App\Models\Process;
use App\Processes\WorkingCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WorkingCopyController extends Controller
{
    public function update(UpdateWorkingCopyRequest $request, Process $process, WorkingCopy $workingCopy): JsonResponse
    {
        $base = $request->integer('base_revision_id');

        $state = $request->exists('document')
            ? $workingCopy->editDocument($process, $request->array('document'), $base)
            : $workingCopy->edit($process, (string) $request->string('content'), $base);

        return response()->json($state->toArray());
    }

    public function undo(Request $request, Process $process, WorkingCopy $workingCopy): JsonResponse
    {
        return $this->move($request, $process, $workingCopy, 'undo');
    }

    public function redo(Request $request, Process $process, WorkingCopy $workingCopy): JsonResponse
    {
        return $this->move($request, $process, $workingCopy, 'redo');
    }

    public function reset(Request $request, Process $process, WorkingCopy $workingCopy): JsonResponse
    {
        $base = $request->integer('base_revision_id');
        $request->validate(['base_revision_id' => ['required', 'integer']]);
        $state = $workingCopy->reset($process, $base);

        return response()->json($state->toArray());
    }

    public function layout(UpdateLayoutRequest $request, Process $process, WorkingCopy $workingCopy): Response
    {
        $workingCopy->saveLayout($process, $request->input('positions'));

        return response()->noContent();
    }

    private function move(Request $request, Process $process, WorkingCopy $workingCopy, string $direction): JsonResponse
    {
        $request->validate(['base_revision_id' => ['required', 'integer']]);
        $base = $request->integer('base_revision_id');
        $state = $direction === 'undo'
            ? $workingCopy->undo($process, $base)
            : $workingCopy->redo($process, $base);

        return response()->json($state->toArray());
    }
}
