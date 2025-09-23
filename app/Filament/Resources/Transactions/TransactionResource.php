<?php

declare(strict_types=1);

namespace App\Filament\Resources\Transactions;

use App\Enums\CurrencyEnum;
use App\Filament\Resources\Transactions\Pages\ManageTransactions;
use App\Models\Transaction;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Transaction';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('source_id')
                    ->relationship('account', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->label('Account'),
                TextInput::make('category_id')
                    ->numeric(),
                TextInput::make('description'),
                Textarea::make('notes')
                    ->columnSpanFull(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('amount_jpy')
                    ->numeric()
                    ->label('Amount (JPY)')
                    ->prefix('¥')
                    ->placeholder('Auto-calculated from exchange rates')
                    ->helperText('Leave blank to auto-calculate using the conversion command, or enter manually'),
                TextInput::make('remaining_balance_after')
                    ->numeric(),
                Select::make('currency')
                    ->required()
                    ->options(CurrencyEnum::asOptionsArray())
                    ->default(CurrencyEnum::JPY)
                    ->searchable()
                    ->label('Currency'),
                DateTimePicker::make('transaction_time')
                    ->required(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('account.name')
                    ->label('Account'),
                TextEntry::make('account.type')
                    ->label('Account Type')
                    ->formatStateUsing(fn ($state) => $state?->getLabel()),
                TextEntry::make('account.provider')
                    ->label('Provider')
                    ->formatStateUsing(fn ($state) => $state?->getLabel()),
                TextEntry::make('category_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('description')
                    ->placeholder('-'),
                TextEntry::make('notes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('amount')
                    ->numeric()
                    ->formatStateUsing(fn ($record) => number_format($record->amount, 2).' '.$record->currency->value),
                TextEntry::make('amount_jpy')
                    ->numeric()
                    ->label('Amount (JPY)')
                    ->formatStateUsing(fn ($state) => $state ? '¥'.number_format($state, 0) : 'Not converted')
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->weight('medium'),
                TextEntry::make('remaining_balance_after')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('currency')
                    ->badge()
                    ->formatStateUsing(fn ($state) => mb_strtoupper($state->value))
                    ->color(fn ($state) => match ($state) {
                        CurrencyEnum::JPY => 'success',
                        CurrencyEnum::USD => 'info',
                        default => 'gray',
                    }),
                TextEntry::make('transaction_time')
                    ->dateTime(),
                TextEntry::make('created_at')
                    ->dateTime(),
                TextEntry::make('updated_at')
                    ->dateTime(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Transaction')
            ->columns([
                TextColumn::make('account.name')
                    ->label('Account')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category_id')
                    ->numeric()
                    ->sortable()
                    ->hidden(),
                TextColumn::make('description')
                    ->searchable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->sortable()
                    ->formatStateUsing(fn ($record) => number_format($record->amount, 2).' '.$record->currency->value),
                TextColumn::make('amount_jpy')
                    ->numeric()
                    ->sortable()
                    ->label('Amount (JPY)')
                    ->formatStateUsing(fn ($state) => $state ? '¥'.number_format($state, 0) : '-')
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->weight('medium'),
                TextColumn::make('remaining_balance_after')
                    ->numeric()
                    ->sortable()
                    ->hidden(),
                TextColumn::make('currency')
                    ->badge()
                    ->formatStateUsing(fn ($state) => mb_strtoupper($state->value))
                    ->color(fn ($state) => match ($state) {
                        CurrencyEnum::JPY => 'success',
                        CurrencyEnum::USD => 'info',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('transaction_time')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->hidden(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->hidden(),
            ])
            ->filters([
                SelectFilter::make('account')
                    ->relationship('account', 'name')
                    ->label('Account')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('transaction_type')
                    ->label('Transaction Type')
                    ->placeholder('All Transactions')
                    ->trueLabel('Debits')
                    ->falseLabel('Credits')
                    ->queries(
                        true: fn (Builder $query) => $query->where('amount', '<', 0),
                        false: fn (Builder $query) => $query->where('amount', '>', 0),
                        blank: fn (Builder $query) => $query, // In this example, we do not want to filter the query when it is blank.
                    ),
                SelectFilter::make('currency')
                    ->label('Currency')
                    ->options(CurrencyEnum::asOptionsArray()),
                TernaryFilter::make('has_jpy_conversion')
                    ->label('JPY Conversion Status')
                    ->placeholder('All Transactions')
                    ->trueLabel('Has JPY Amount')
                    ->falseLabel('Missing JPY Amount')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('amount_jpy'),
                        false: fn (Builder $query) => $query->whereNull('amount_jpy'),
                        blank: fn (Builder $query) => $query,
                    ),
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
            ])->paginated()
            ->defaultPaginationPageOption(50);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTransactions::route('/'),
        ];
    }
}
