<?php

declare(strict_types=1);

namespace App\Enums;

use App\Imports\FirstTechFedImport;
use App\Imports\MufjCsvImport;
use App\Imports\SbiShinseiCsvImport;

enum TransactionSourceEnum: string
{
    case SBI_SHINSEI = 'sbi_shinsei';
    case MUFJ = 'mufj';
    case FIRST_TECH = 'first_tech';

    public static function asOptionsArray(): array
    {
        return collect(self::cases())
            ->mapWithKeys(function (self $value, $key) {
                return [$value->value => $value->getLabel()];
            })->toArray();
    }

    public function getImportClass(): string
    {
        return match ($this) {
            self::SBI_SHINSEI => SbiShinseiCsvImport::class,
            self::MUFJ => MufjCsvImport::class,
            self::FIRST_TECH => FirstTechFedImport::class,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::SBI_SHINSEI => 'SBI Shinsei',
            self::MUFJ => 'MUFJ',
            self::FIRST_TECH => 'First Tech',
        };
    }
}
