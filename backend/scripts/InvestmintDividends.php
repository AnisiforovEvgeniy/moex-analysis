<?php

declare(strict_types=1);

final class InvestmintDividends
{
    private const URL = 'https://mcp.investmint.ru/mcp';

    public function __construct(private readonly Closure $post) {}

    public function dividends(string $ticker, string $from, string $till): array
    {
        $payload = $this->request($ticker, 'history');

        if (($payload['ticker'] ?? null) !== $ticker || ! is_array($payload['history'] ?? null) ||
            ! array_is_list($payload['history'])) {
            throw new RuntimeException("Инвестминт: история {$ticker} недоступна или пришёл неожиданный ответ.");
        }

        $dividends = [];
        foreach ($payload['history'] as $entry) {
            if (($entry['kind'] ?? null) !== 'official') {
                continue;
            }

            $registry = isoDate($entry['record_date'] ?? '');
            if ($registry < $from || $registry > $till) {
                continue;
            }

            $amount = $entry['amount'] ?? null;
            if (! is_numeric($amount) || (float) $amount <= 0) {
                throw new RuntimeException("Инвестминт: для {$ticker} на {$registry} не указана положительная сумма выплаты.");
            }
            $lastBuy = $entry['buy_before'] ?? '';
            if ($lastBuy !== '' && isoDate($lastBuy) >= $registry) {
                // Older records may repeat the registry date in this field.
                $lastBuy = '';
            }
            $dividends[] = [
                'registryclosedate' => $registry,
                'value' => (float) $amount,
                'currencyid' => 'RUB',
                'last_buy' => $lastBuy,
                'status' => 'официальная запись',
                'raw' => $entry,
            ];
        }

        return $dividends;
    }

    /** @return array{record_date: string, amount: float, period: ?string, source: ?string, raw: array}|null */
    public function upcoming(string $ticker, ?array $payload = null): ?array
    {
        $payload ??= $this->request($ticker, 'upcoming');
        if (($payload['ticker'] ?? null) !== $ticker || ! array_key_exists('upcoming', $payload)) {
            throw new RuntimeException("Инвестминт: не получены ближайшие дивиденды для {$ticker}.");
        }

        $entry = $payload['upcoming'];
        if ($entry === null || (is_array($entry) && (($entry['kind'] ?? null) !== 'official'))) {
            return null;
        }
        if (! is_array($entry)) {
            throw new RuntimeException("Инвестминт: неожиданный формат ближайшей выплаты {$ticker}.");
        }

        $recordDate = isoDate($entry['record_date'] ?? '');
        $amount = $entry['amount'] ?? null;
        if (! is_numeric($amount) || ! is_finite((float) $amount) || (float) $amount <= 0) {
            throw new RuntimeException("Инвестминт: для {$ticker} на {$recordDate} не указана положительная сумма выплаты.");
        }

        $source = $entry['source'] ?? null;
        $validSource = is_string($source) && filter_var($source, FILTER_VALIDATE_URL) && parse_url($source, PHP_URL_SCHEME) === 'https';
        $period = trim((string) ($entry['period'] ?? ''));

        return [
            'record_date' => $recordDate,
            'amount' => (float) $amount,
            'period' => $period === '' ? null : $period,
            'source' => $validSource ? $source : null,
            'raw' => $entry,
        ];
    }

    private function request(string $ticker, string $action): array
    {
        $client = new McpHttpClient(self::URL, $this->post);
        $client->initialize();
        $result = $client->rpc('tools/call', [
            'name' => 'investmint_dividends',
            'arguments' => ['ticker' => $ticker, 'action' => $action],
        ]);
        if (preg_match('/\brate_limited\b/', json_encode($result, JSON_THROW_ON_ERROR)) === 1) {
            throw new RuntimeException("Инвестминт: rate_limited для {$ticker}.");
        }
        if ($result['isError'] ?? false) {
            throw new RuntimeException("Инвестминт: ошибка получения дивидендов для {$ticker}.");
        }

        $payload = $result['structuredContent'] ?? null;
        if ($payload === null) {
            foreach ($result['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'text') {
                    $payload = json_decode($part['text'] ?? '', true);
                    if (is_array($payload)) {
                        break;
                    }
                }
            }
        }
        if (! is_array($payload) || ($payload['ticker'] ?? null) !== $ticker) {
            throw new RuntimeException("Инвестминт: неожиданный ответ по тикеру {$ticker}.");
        }

        return $payload;
    }
}
