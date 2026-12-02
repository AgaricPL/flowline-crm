<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\CustomerType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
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
            ]);
    }
}
