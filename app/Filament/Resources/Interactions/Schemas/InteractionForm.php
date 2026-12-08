<?php

namespace App\Filament\Resources\Interactions\Schemas;

use App\Enums\Direction;
use App\Enums\InteractionType;
use App\Rules\InteractionMeta;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class InteractionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->required(),
                Select::make('type')
                    ->options(InteractionType::class)
                    ->required(),
                Select::make('direction')
                    ->options(Direction::class)
                    ->required(),
                DateTimePicker::make('occurred_at')
                    ->required(),
                TextInput::make('channel')
                    ->required(),
                TextInput::make('external_id'),
                Select::make('reply_to_id')
                    ->relationship('replyTo', 'id'),
                KeyValue::make('meta')
                    ->rules(fn (Get $get): array => [new InteractionMeta($get('type'))])
                    ->columnSpanFull(),
            ]);
    }
}
