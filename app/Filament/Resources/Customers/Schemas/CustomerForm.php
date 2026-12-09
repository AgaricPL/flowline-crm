<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\ContactKind;
use App\Enums\CustomerType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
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
                    ->default(CustomerType::Business)
                    ->required()
                    ->live()
                    ->columnSpanFull(),

                Section::make('Company')
                    ->visible(fn (Get $get): bool => self::isBusiness($get))
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('name')
                            ->label('Company name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('tax_id')
                            ->label('Tax ID')
                            ->helperText('VAT number or local tax number, e.g. NIP.')
                            ->maxLength(255),
                        TextInput::make('website')
                            ->placeholder('example.com')
                            ->maxLength(255)
                            ->rule('regex:/^(https?:\/\/)?[^\s\/.]+(\.[^\s\/.]+)+(\/\S*)?$/i')
                            ->validationMessages(['regex' => 'Enter a website address such as example.com.'])
                            ->columnSpanFull(),
                    ]),

                Section::make('Person')
                    ->visible(fn (Get $get): bool => ! self::isBusiness($get))
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('first_name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('last_name')
                            ->required()
                            ->maxLength(255),
                    ]),

                Section::make('Address')
                    ->columns(3)
                    ->columnSpanFull()
                    ->collapsible()
                    ->components([
                        TextInput::make('address_line')
                            ->label('Street and number')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('postal_code')
                            ->maxLength(20),
                        TextInput::make('city')
                            ->maxLength(255),
                        TextInput::make('country')
                            ->maxLength(255),
                    ]),

                Repeater::make('contacts')
                    ->relationship()
                    ->label('Emails and phone numbers')
                    ->helperText('For a company, add the person you talk to in each row.')
                    ->addActionLabel('Add contact')
                    ->columnSpanFull()
                    ->defaultItems(1)
                    ->components([
                        Grid::make(['default' => 1, 'md' => 4])
                            ->components([
                                Select::make('kind')
                                    ->options(ContactKind::class)
                                    ->required()
                                    ->default(ContactKind::Email)
                                    ->live(),
                                TextInput::make('value')
                                    ->label(fn (Get $get): string => self::isEmail($get) ? 'Email' : 'Phone')
                                    ->required()
                                    ->email(fn (Get $get): bool => self::isEmail($get))
                                    ->tel(fn (Get $get): bool => ! self::isEmail($get)),
                                TextInput::make('name')
                                    ->label('Contact person')
                                    ->placeholder('Anna Smith, sales')
                                    ->maxLength(255),
                                TextInput::make('label')
                                    ->required()
                                    ->default('Work')
                                    ->placeholder('Work'),
                            ]),
                    ]),

                Textarea::make('notes')
                    ->label('Who is this?')
                    ->helperText('What they do, how you met, what they need.')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    private static function isBusiness(Get $get): bool
    {
        $type = $get('type');

        return $type === null || $type === CustomerType::Business || $type === CustomerType::Business->value;
    }

    private static function isEmail(Get $get): bool
    {
        $kind = $get('kind');

        return $kind === null || $kind === ContactKind::Email || $kind === ContactKind::Email->value;
    }
}
