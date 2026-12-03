<?php

namespace App\Http\Controllers;

use App\Models\Process;
use App\Processes\ProcessFormat;
use App\Processes\ProcessSerializer;
use App\Processes\WorkingCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class ProcessExportController extends Controller
{
    public function __invoke(Request $request, Process $process, WorkingCopy $workingCopy): JsonResponse|Response
    {
        $format = $request->query('format');

        if (! in_array($format, ['yaml', 'json'], true)) {
            return response()->json(['message' => 'Choose yaml or json.'], 422);
        }

        $state = $workingCopy->state($process)->toArray();

        if (! $state['is_valid'] || ! is_array($state['document'])) {
            return response()->json(['message' => 'Fix the errors before exporting.'], 422);
        }

        $body = (new ProcessSerializer)->serialize(
            $state['document'],
            $format === 'json' ? ProcessFormat::Json : ProcessFormat::Yaml,
        );

        return response($body, 200, [
            'Content-Type' => $format === 'json' ? 'application/json' : 'application/yaml',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($process->name).'.'.$format.'"',
        ]);
    }
}
