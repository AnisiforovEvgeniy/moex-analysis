<?php

declare(strict_types=1);

require_once __DIR__.'/McpHttpClient.php';
require_once __DIR__.'/InvestmintDividends.php';

const ISS = 'https://iss.moex.com/iss';

function issRows(string $path, string $block, array $params = []): array
{
    $url = ISS.$path.'?'.http_build_query(['iss.meta' => 'off', 'iss.only' => $block] + $params);
    static $curl;
    $curl ??= curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_USERAGENT => 'MOEX dividend gap console report/1.0',
    ]);
    $caFile = getenv('MOEX_ISS_CA_FILE') ?: (getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA').'/MOEX/iss-root.pem' : '');
    if ($caFile !== '' && is_readable($caFile) && ! ini_get('curl.cainfo')) {
        curl_setopt($curl, CURLOPT_CAINFO, $caFile);
    }
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $transient = in_array(curl_errno($curl), [CURLE_COULDNT_CONNECT, CURLE_OPERATION_TIMEDOUT, CURLE_RECV_ERROR], true)
            || in_array($status, [408, 429, 500, 502, 503, 504], true);
        if (! $transient || $attempt === 5) {
            break;
        }
        usleep($attempt * 500_000);
    }

    if ($body === false) {
        throw new RuntimeException("ISS {$path}: ".curl_error($curl));
    }
    if ($status !== 200) {
        throw new RuntimeException("ISS {$path}: HTTP {$status}");
    }

    $table = json_decode($body, true, flags: JSON_THROW_ON_ERROR)[$block] ?? null;
    if (! is_array($table['columns'] ?? null) || ! is_array($table['data'] ?? null)) {
        throw new RuntimeException("ISS {$path}: отсутствует таблица {$block}.");
    }

    return array_map(
        static fn (array $row): array => array_combine($table['columns'], $row),
        $table['data'],
    );
}

function issCandlePages(string $ticker, string $from, string $till, callable $fetch): Generator
{
    $path = "/engines/stock/markets/shares/boards/TQBR/securities/{$ticker}/candles.json";
    $start = 0;
    $lastPageStart = null;

    while ($rows = $fetch($path, 'candles', [
        'interval' => 24,
        'from' => $from,
        'till' => $till,
        'start' => $start,
        'candles.columns' => 'begin,end,open,high,low,close,volume,value',
    ])) {
        if ($rows[0]['begin'] === $lastPageStart) {
            throw new RuntimeException('ISS повторил страницу свечей при пагинации.');
        }
        $lastPageStart = $rows[0]['begin'];
        $start += count($rows);

        yield $rows;
    }
}

function dailyCandles(string $ticker, string $from, string $till, callable $fetch): array
{
    $candles = [];
    foreach (issCandlePages($ticker, $from, $till, $fetch) as $page) {
        foreach ($page as $row) {
            $day = substr($row['begin'], 0, 10);
            if ($day >= $from && $day <= $till && $row['open'] > 0 && $row['high'] > 0 && $row['close'] > 0) {
                $candles[$day] = $row;
            }
        }
    }

    ksort($candles);

    return $candles;
}

function isoDate(string $value): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException("Ожидалась дата YYYY-MM-DD, получено: {$value}");
    }

    return $value;
}
