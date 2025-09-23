<?php

declare(strict_types=1);

namespace App\Enums;

use Illuminate\Support\Str;

enum AccountTypeEnum: string
{
    case CHECKING = 'checking';
    case SAVINGS = 'savings';
    case INVESTMENTS = 'investments';
    case RETIREMENT = 'retirement';
    case CREDIT = 'credit';

    public static function asOptionsArray(): array
    {
        return collect(self::cases())
            ->mapWithKeys(function (self $value, $key) {
                return [$value->value => $value->getLabel()];
            })->toArray();
    }

    public function getLabel(): string
    {
        return Str::title($this->value);
    }
}
