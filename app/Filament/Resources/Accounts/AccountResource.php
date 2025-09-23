<?php

declare(strict_types=1);

namespace App\Filament\Resources\Accounts;

use App\Enums\AccountTypeEnum;
use App\Enums\TransactionSourceEnum;
use App\Filament\Resources\AccountResource\Pages;
use App\Models\Account;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class AccountResource extends Resource
{
    protected static ?string $model = Account::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->label('Account Name'),

                Select::make('type')
                    ->required()
                    ->options(AccountTypeEnum::asOptionsArray())
                    ->label('Account Type'),

                Select::make('provider')
                    ->required()
                    ->options(TransactionSourceEnum::asOptionsArray())
                    ->label('Provider/Bank'),

                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required()
                    ->label('Account Owner'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')
                    ->label('Account Name'),

                TextEntry::make('type')
                    ->label('Account Type')
                    ->formatStateUsing(fn (AccountTypeEnum $state): string => $state->getLabel()),

                TextEntry::make('provider')
                    ->label('Provider/Bank')
                    ->formatStateUsing(fn (TransactionSourceEnum $state): string => $state->getLabel()),

                TextEntry::make('user.name')
                    ->label('Account Owner'),

                TextEntry::make('created_at')
                    ->dateTime()
                    ->label('Created'),

                TextEntry::make('updated_at')
                    ->dateTime()
                    ->label('Last Updated'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label('Account Name'),

                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (AccountTypeEnum $state): string => $state->getLabel())
                    ->color(fn (AccountTypeEnum $state): string => match ($state) {
                        AccountTypeEnum::CHECKING => 'success',
                        AccountTypeEnum::SAVINGS => 'info',
                        default => 'gray',
                    })
                    ->sortable()
                    ->label('Type'),

                TextColumn::make('provider')
                    ->formatStateUsing(fn (TransactionSourceEnum $state): string => $state->getLabel())
                    ->sortable()
                    ->label('Provider'),

                TextColumn::make('user.name')
                    ->searchable()
                    ->sortable()
                    ->label('Owner'),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Created')
                    ->since(),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Updated')
                    ->since()
                    ->hidden(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Account Type')
                    ->options(AccountTypeEnum::asOptionsArray()),

                SelectFilter::make('provider')
                    ->label('Provider')
                    ->options(TransactionSourceEnum::asOptionsArray()),

                SelectFilter::make('user')
                    ->relationship('user', 'name')
                    ->label('Account Owner'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccounts::route('/'),
            'create' => Pages\CreateAccount::route('/create'),
            'view' => Pages\ViewAccount::route('/{record}'),
            'edit' => Pages\EditAccount::route('/{record}/edit'),
        ];
    }
}
