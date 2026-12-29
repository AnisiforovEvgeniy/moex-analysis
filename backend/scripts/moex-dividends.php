<?php

declare(strict_types=1);

require_once __DIR__.'/MoexMarketSources.php';

const T_PLUS_ONE = '2023-07-31';

function gapResult(string $registry, array $candles, ?string $verifiedLastBuy): array
{
    $result = ['lastBuy' => null, 'exDate' => null, 'base' => null, 'gap' => null,
        'closed' => null, 'sessions' => null, 'method' => null, 'status' => 'мало свечей'];

    $dates = array_keys($candles);
    $lastBuy = $verifiedLastBuy;
    $result['method'] = $lastBuy === null ? 'оценка' : 'введена';

    if ($lastBuy === null) {
        if ($registry < '2014-01-01' || ($registry >= '2023-07-28' && $registry <= '2023-08-02')) {
            $result['status'] = 'нужна дата покупки';

            return $result;
        }
        // Estimation: trading days with candles serve as a proxy for settlement days.
        $before = array_values(array_filter($dates, static fn (string $date): bool => $date < $registry));
        $lag = $registry >= T_PLUS_ONE ? 1 : 2;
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
                $result['status'] = 'не было';

                return $result;
            }
        }
        if ((float) $candle['high'] >= $base) {
            $result['closed'] = $day;
            $result['sessions'] = $sessions;
            $result['status'] = 'закрыт';

            return $result;
        }
    }

    $result['status'] = $sessions > 0 ? 'не закрыт в выборке' : 'нет свечи после отсечки';

    return $result;
}

function runReport(array $args, callable $fetch, callable $loadDividends): void
{
    if ($args === [] || in_array('--help', $args, true)) {
        echo "php scripts/moex-dividends.php TICKER [--from=YYYY-MM-DD] [--till=YYYY-MM-DD] [--last-buy=РЕЕСТР:ПОКУПКА]\n";

        return;
    }

    $ticker = strtoupper(array_shift($args));
    if (! preg_match('/\A[A-Z0-9][A-Z0-9._-]{0,35}\z/', $ticker)) {
        throw new InvalidArgumentException('Укажите тикер акции, например SBER.');
    }

    $yesterday = new DateTimeImmutable('yesterday', new DateTimeZone('Europe/Moscow'));
    $from = '2014-01-01';
    $till = $yesterday->format('Y-m-d');
    $lastBuyDates = [];
    foreach ($args as $arg) {
        [$name, $value] = array_pad(explode('=', $arg, 2), 2, '');
        switch ($name) {
            case '--from':
                $from = isoDate($value);
                break;
            case '--till':
                $till = isoDate($value);
                break;
            case '--last-buy':
                [$registry, $lastBuy] = array_pad(explode(':', $value, 2), 2, '');
                $registry = isoDate($registry);
                $lastBuy = isoDate($lastBuy);
                if ($lastBuy >= $registry) {
                    throw new InvalidArgumentException('Дата покупки должна быть раньше даты реестра.');
                }
                $lastBuyDates[$registry] = $lastBuy;
                break;
            default:
                throw new InvalidArgumentException("Неизвестный параметр: {$name}");
        }
    }
    if ($from > $till || $till > $yesterday->format('Y-m-d')) {
        throw new InvalidArgumentException('Начало периода не может быть позже конца, а конец позже вчерашнего дня по Москве.');
    }

    $description = $fetch("/securities/{$ticker}.json", 'description');
    $fields = array_column($description, 'value', 'name');
    if (! isset($fields['NAME'])) {
        throw new RuntimeException("Тикер {$ticker} не найден в справочнике ISS.");
    }

    $dividendRows = $loadDividends($ticker, $from, $till);

    $manualLastBuyDates = $lastBuyDates;
    $events = [];
    foreach ($dividendRows as $row) {
        $date = $row['registryclosedate'];
        if ($date >= $from && $date <= $till && $row['value'] > 0) {
            $key = $date.'|'.$row['currencyid'].'|'.$row['value'];
            $events[$key] = ['date' => $date, 'currency' => $row['currencyid'], 'amount' => (float) $row['value'], 'status' => $row['status'] ?? ''];
            if ($row['last_buy'] !== '') {
                $lastBuyDates[$date] ??= $row['last_buy'];
            }
        }
    }
    ksort($events);
    $years = array_unique(array_map(static fn (array $event): string => substr($event['date'], 0, 4), $events));

    echo "{$ticker} | {$fields['NAME']}\n";
    echo "ISS MOEX | TQBR | период {$from} — {$till}\n";
    echo 'Лет с дивидендными записями по датам реестра: '.count($years).' | '.implode(', ', $years)."\n";
    echo "Источник дивидендов: Инвестминт MCP\n";
    echo 'Дивидендных записей в выборке: '.count($events)."\n";
    if ($events === []) {
        return;
    }

    $firstEvent = reset($events);
    $firstDate = min($firstEvent['date'], ...array_values($lastBuyDates ?: [$firstEvent['date']]));
    $warmup = (new DateTimeImmutable($firstDate))->modify('-14 days')->format('Y-m-d');
    $candles = dailyCandles($ticker, $warmup, $till, $fetch);

    echo 'Свечей: '.count($candles);
    if ($candles !== []) {
        echo ' | '.array_key_first($candles).' — '.array_key_last($candles);
    }
    echo "\n\n";
    echo "Реестр | Дивиденд/акцию | Статус выплаты | Покупка | Основание | Цена до | Доходность | Первый день без права | Гэп | Закрытие | Сессий | Статус\n";
    foreach ($events as $event) {
        $date = $event['date'];
        $currency = $event['currency'];
        $amount = $event['amount'];
        $gap = gapResult($date, $candles, $lastBuyDates[$date] ?? null);
        $yield = $gap['base'] !== null && in_array($currency, ['RUB', 'SUR', 'RUR'], true)
            ? $amount / $gap['base'] * 100 : null;
        $decimal = static fn (?float $value): string => $value === null ? '—' : number_format($value, 2, '.', '');
        $percent = static fn (?float $value): string => $value === null ? '—' : $decimal($value).'%';

        echo implode(' | ', [
            $date,
            rtrim(rtrim(number_format($amount, 10, '.', ''), '0'), '.')." {$currency}",
            $event['status'] !== '' ? $event['status'] : '—',
            $gap['lastBuy'] ?? '—',
            $gap['method'] === 'введена' && ! isset($manualLastBuyDates[$date]) ? 'источник' : $gap['method'],
            $decimal($gap['base']),
            $percent($yield),
            $gap['exDate'] ?? '—',
            $percent($gap['gap']),
            $gap['closed'] ?? '—',
            $gap['sessions'] ?? '—',
            $gap['status'],
        ])."\n";
    }
}

if (isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    try {
        $investmint = new InvestmintDividends(postMcpJson(...));
        runReport(array_slice($argv, 1), issRows(...), $investmint->dividends(...));
    } catch (Throwable $exception) {
        fwrite(STDERR, 'Ошибка: '.$exception->getMessage().PHP_EOL);
        exit(1);
    }
}
