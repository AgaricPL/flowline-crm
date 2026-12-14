<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Enums\ContactKind;
use App\Enums\CustomerType;
use App\Models\Customer;
use App\Models\CustomerContact;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('contacts'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->weight('medium')
                    ->description(fn (Customer $record): ?string => filled($record->notes) ? Str::limit($record->notes, 60) : null)
                    ->searchable(['name', 'first_name', 'last_name', 'tax_id', 'notes'])
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (CustomerType $state): string => $state === CustomerType::Business ? 'info' : 'gray'),
                TextColumn::make('timeline')
                    ->label('Show timeline')
                    ->getStateUsing(fn (): string => 'Show timeline')
                    ->url(fn (Customer $record): string => route('timeline.show', $record)),
                TextColumn::make('email')
                    ->label('Email')
                    ->getStateUsing(fn (Customer $record): string => self::contactValues($record, ContactKind::Email))
                    ->searchable(query: fn (Builder $query, string $search): Builder => self::searchContacts($query, ContactKind::Email, $search))
                    ->copyable(),
                TextColumn::make('phone')
                    ->label('Phone')
                    ->getStateUsing(fn (Customer $record): string => self::contactValues($record, ContactKind::Phone))
                    ->searchable(query: fn (Builder $query, string $search): Builder => self::searchContacts($query, ContactKind::Phone, $search)),
                TextColumn::make('contact_person')
                    ->label('Contact person')
                    ->getStateUsing(fn (Customer $record): ?string => $record->contacts->pluck('name')->filter()->unique()->join(', ') ?: null)
                    ->placeholder('—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('contacts', fn (Builder $contacts) => $contacts
                        ->where('name', 'like', '%'.$search.'%')))
                    ->toggleable(),
                TextColumn::make('city')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('website')
                    ->formatStateUsing(fn (Customer $record): ?string => $record->websiteHost())
                    ->url(fn (Customer $record): ?string => $record->websiteUrl(), shouldOpenInNewTab: true)
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('tax_id')
                    ->label('Tax ID')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('address')
                    ->label('Address')
                    ->getStateUsing(fn (Customer $record): ?string => $record->addressSummary())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Added')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options(CustomerType::class),
            ])
            ->recordActions([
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

    private static function searchContacts(Builder $query, ContactKind $kind, string $search): Builder
    {
        return $query->whereHas('contacts', fn (Builder $contacts) => $contacts
            ->where('kind', $kind->value)
            ->where('value', 'like', '%'.$search.'%'));
    }
}
