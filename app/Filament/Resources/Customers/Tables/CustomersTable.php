<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Enums\ContactKind;
use App\Models\Customer;
use App\Models\CustomerContact;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('contacts'))
            ->columns([
                TextColumn::make('type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->getStateUsing(fn (Customer $record): string => self::contactValues($record, ContactKind::Email)),
                TextColumn::make('phone')
                    ->getStateUsing(fn (Customer $record): string => self::contactValues($record, ContactKind::Phone)),
                TextColumn::make('tax_id')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('showTimeline')
                    ->label('Show timeline')
                    ->url(fn (Customer $record): string => route('timeline.show', $record)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function contactValues(Customer $customer, ContactKind $kind): string
    {
        return $customer->contacts
            ->filter(fn (CustomerContact $contact): bool => $contact->kind === $kind)
            ->pluck('value')
            ->join(', ');
    }
}
