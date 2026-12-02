<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadProcessRequest;
use App\Models\Process;
use App\Processes\CheckResult;
use App\Processes\ProcessImporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ProcessController extends Controller
{
    public function index(): View
    {
        return view('processes.index', [
            'processes' => Process::query()->latest('updated_at')->get(),
        ]);
    }

    public function store(UploadProcessRequest $request, ProcessImporter $importer): JsonResponse
    {
        $uploaded = $request->file('file');
        $content = file_get_contents($uploaded->getRealPath());

        if ($content === false || ! mb_check_encoding($content, 'UTF-8')) {
            return response()->json([
                'message' => 'The file must be UTF-8 text.',
                'errors' => [],
            ], 422);
        }

        $result = $importer->import($content, $uploaded->getClientOriginalName());

        if ($result instanceof CheckResult) {
            return response()->json([
                'message' => 'The file has errors.',
                'errors' => $result->errorsArray(),
            ], 422);
        }

        return response()->json([
            'redirect' => route('processes.edit', $result),
        ], 201);
    }

    public function storeBlank(ProcessImporter $importer): RedirectResponse
    {
        return redirect()->route('processes.edit', $importer->createBlank());
    }
}
