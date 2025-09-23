<?php

declare(strict_types=1);

namespace App\Enums;

enum CurrencyEnum: string
{
    case JPY = 'jpy';
    case USD = 'usd';

    public static function asOptionsArray(): array
    {
        return collect(self::cases())
            ->mapWithKeys(function (self $value, $key) {
                return [$value->value => $value->getLabel()];
            })->toArray();
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::JPY => 'Yen',
            self::USD => 'USD',
        };
    }
}
