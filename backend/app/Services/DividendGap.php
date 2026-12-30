<?php

namespace App\Services;

use DateTimeImmutable;

final class DividendGap
{
    private const T_PLUS_ONE = '2023-07-31';

    /** @var array<string, string> */
    public const array STATUS_LABELS = [
        'insufficient_data' => 'мало свечей',
        'missing_purchase_date' => 'нужна дата покупки',
        'no_gap' => 'не было',
        'closed' => 'закрыт',
        'open' => 'не закрыт в выборке',
        'missing_ex_session' => 'нет свечи после отсечки',
    ];

    public static function calculate(string $registry, array $candles, ?string $verifiedLastBuy): array
    {
        $result = ['lastBuy' => null, 'exDate' => null, 'base' => null, 'gap' => null,
            'closed' => null, 'sessions' => null, 'method' => null, 'status' => 'insufficient_data'];

        $dates = array_keys($candles);
        $lastBuy = $verifiedLastBuy;
        $result['method'] = $lastBuy === null ? 'estimated' : 'provided';

        if ($lastBuy === null) {
            if ($registry < '2014-01-01' || ($registry >= '2023-07-28' && $registry <= '2023-08-02')) {
                $result['status'] = 'missing_purchase_date';

                return $result;
            }
            // Estimation: trading days with candles serve as a proxy for settlement days.
            $before = array_values(array_filter($dates, static fn (string $date): bool => $date < $registry));
            $lag = $registry >= self::T_PLUS_ONE ? 1 : 2;
            $lastBuy = $before[count($before) - $lag] ?? null;
            if ($lastBuy !== null && $lastBuy < (new DateTimeImmutable($registry))->modify('-14 days')->format('Y-m-d')) {
                $lastBuy = null;
            }
        }

        $result['lastBuy'] = $lastBuy;
        if ($lastBuy === null || ! isset($candles[$lastBuy])) {
            return $result;
        }

        $base = (float) $candles[$lastBuy]['close'];
        $result['base'] = $base;
        $latestExDate = (new DateTimeImmutable($lastBuy))->modify('+7 days')->format('Y-m-d');
        $sessions = 0;

        foreach ($candles as $day => $candle) {
            if ($day <= $lastBuy) {
                continue;
            }
            $sessions++;

            if ($sessions === 1) {
                if ($day > $latestExDate) {
                    return $result;
                }
                $result['exDate'] = $day;
                $result['gap'] = ((float) $candle['open'] / $base - 1) * 100;
                if ((float) $candle['open'] >= $base) {
                    $result['status'] = 'no_gap';

                    return $result;
                }
            }
            if ((float) $candle['high'] >= $base) {
                $result['closed'] = $day;
                $result['sessions'] = $sessions;
                $result['status'] = 'closed';

                return $result;
            }
        }

        $result['status'] = $sessions > 0 ? 'open' : 'missing_ex_session';

        return $result;
    }
}
