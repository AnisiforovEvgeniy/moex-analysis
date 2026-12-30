<?php

namespace App\Services;

final class CompanyDisplayName
{
    private const array ALIASES = [
        'AFKS' => 'АФК Система',
        'AFLT' => 'Аэрофлот',
        'GMKN' => 'Норникель',
        'LKOH' => 'ЛУКОЙЛ',
        'MOEX' => 'Мосбиржа',
        'MTSS' => 'МТС',
        'SBER' => 'Сбер',
        'SBERP' => 'Сбер',
    ];

    public static function format(string $ticker, string $company, string $kind): string
    {
        $name = self::ALIASES[$ticker] ?? self::baseName($ticker, $company);

        return $kind === 'preferred_share' ? $name.' ап' : $name;
    }

    private static function baseName(string $ticker, string $company): string
    {

        $name = trim(preg_replace('/^(?:(?:публичное|непубличное|открытое|закрытое)\s+)?(?:акционерное\s+общество|общество\s+с\s+ограниченной\s+ответственностью|ПАО|НАО|ОАО|ЗАО|АО|ООО)\s+/iu', '', trim($company)) ?? $company);

        if (preg_match('/[«„“]([^«»„“”]+)[»“”]/u', $name, $matches)
            || preg_match('/"([^"]+)"[^"]*$/u', $name, $matches)) {
            $quoted = trim($matches[1]);
            if ($quoted !== '') {
                return $quoted;
            }
        }

        return $name === '' ? $ticker : $name;
    }
}
