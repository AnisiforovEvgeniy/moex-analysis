<?php

declare(strict_types=1);

final class InvestmintDividends
{
    private const URL = 'https://mcp.investmint.ru/mcp';

    public function __construct(private readonly Closure $post) {}

    public function dividends(string $ticker, string $from, string $till): array
    {
        $client = new McpHttpClient(self::URL, $this->post);
        $client->initialize();
        $result = $client->rpc('tools/call', [
            'name' => 'investmint_dividends',
            'arguments' => ['ticker' => $ticker, 'action' => 'history'],
        ]);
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
}
