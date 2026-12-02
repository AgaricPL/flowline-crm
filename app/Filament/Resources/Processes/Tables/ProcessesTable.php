<?php

namespace App\Filament\Resources\Processes\Tables;

use App\Models\Process;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProcessesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('original_format')->badge(),
                TextColumn::make('revisions_count')->counts('revisions'),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('openEditor')
                    ->label('Open editor')
                    ->url(fn (Process $record): string => route('processes.edit', $record))
                    ->openUrlInNewTab(),
                DeleteAction::make(),
            ]);
    }
}
