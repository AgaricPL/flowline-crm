<?php

namespace App\Filament\Resources\Processes\Pages;

use App\Filament\Resources\Processes\ProcessResource;
use App\Processes\ProcessImporter;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListProcesses extends ListRecords
{
    protected static string $resource = ProcessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createBlank')
                ->label('New process')
                ->action(function (Action $action): void {
                    $process = app(ProcessImporter::class)->createBlank();
                    $action->redirect(route('processes.edit', $process));
                }),
            Action::make('import')
                ->label('Import')
                ->url(route('processes.index')),
        ];
    }
}
