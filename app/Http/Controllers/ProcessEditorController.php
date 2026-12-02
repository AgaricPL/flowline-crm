<?php

namespace App\Http\Controllers;

use App\Models\Process;
use App\Processes\WorkingCopy;
use Illuminate\Contracts\View\View;

class ProcessEditorController extends Controller
{
    public function show(Process $process, WorkingCopy $workingCopy): View
    {
        return view('processes.edit', [
            'process' => $process,
            'state' => $workingCopy->state($process)->toArray(),
            'endpoints' => [
                'workingCopy' => route('processes.working-copy', $process),
                'undo' => route('processes.undo', $process),
                'redo' => route('processes.redo', $process),
                'reset' => route('processes.reset', $process),
                'layout' => route('processes.layout', $process),
                'exportYaml' => route('processes.export', ['process' => $process, 'format' => 'yaml']),
                'exportJson' => route('processes.export', ['process' => $process, 'format' => 'json']),
            ],
        ]);
    }
}
