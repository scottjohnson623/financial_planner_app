<?php

declare(strict_types=1);

namespace App\Filament\Resources\Transactions\Pages;

use App\Enums\TransactionSourceEnum;
use App\Filament\Resources\Transactions\TransactionResource;
use App\Filament\Resources\Transactions\Widgets\TransactionsCountChart;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ManageRecords;
use Maatwebsite\Excel\Facades\Excel;

final class ManageTransactions extends ManageRecords
{
    protected static string $resource = TransactionResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            TransactionsCountChart::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('importCsv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->modalHeading('Import Transactions From CSV')
                ->form([
                    FileUpload::make('file')
                        ->label('CSV file')
                        ->required()
                        ->directory('app/csvs')
                        ->preserveFilenames()
                        ->acceptedFileTypes(['text/csv'])
                        ->maxSize(10240),
                    Select::make('type')
                        ->label('Transaction type')
                        ->options(TransactionSourceEnum::asOptionsArray())
                        ->required(),
                ])
                ->action(function (array $data) {
                    $import_type = TransactionSourceEnum::from($data['type'])->getImportClass();

                    $relativePath = $data['file'];
                    Excel::import(new $import_type(), $relativePath);
                }),

        ];
    }
}
