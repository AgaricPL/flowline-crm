<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\ContactKind;
use App\Enums\CustomerType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->options(CustomerType::class)
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('tax_id'),
                Textarea::make('notes')
                    ->columnSpanFull(),
                Repeater::make('contacts')
                    ->relationship()
                    ->label('Contacts')
                    ->helperText('Add each email address and phone number.')
                    ->addActionLabel('Add contact')
                    ->columnSpanFull()
                    ->defaultItems(1)
                    ->components([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->components([
                                Select::make('kind')
                                    ->options(ContactKind::class)
                                    ->required()
                                    ->default(ContactKind::Email),
                                TextInput::make('value')
                                    ->required()
                                    ->email(fn (Get $get): bool => $get('kind') === ContactKind::Email || $get('kind') === ContactKind::Email->value),
                                TextInput::make('label')
                                    ->required()
                                    ->placeholder('Work'),
                            ]),
                    ]),
            ]);
    }
}
