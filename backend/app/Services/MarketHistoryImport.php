<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class MarketHistoryImport
{
    private const SOURCE_ISS = ['code' => 'moex-iss', 'name' => 'MOEX ISS', 'base_url' => 'https://iss.moex.com/iss'];

    private const SOURCE_INVESTMINT = ['code' => 'investmint', 'name' => 'Инвестминт MCP', 'base_url' => 'https://mcp.investmint.ru/mcp'];

    private const SOURCE_UPCOMING = ['code' => 'investmint-upcoming', 'name' => 'Инвестминт — объявленные дивиденды', 'base_url' => 'https://mcp.investmint.ru/mcp'];

    public function import(string $ticker, ?string $from, string $till, bool $incremental, ?string $only = null, ?array $upcomingPayload = null): array
    {
        require_once base_path('scripts/MoexMarketSources.php');

        if ($only === 'upcoming') {
            return ['dividends_upcoming' => $this->importUpcoming($ticker, $from, $till, $upcomingPayload)];
        }

        $listing = null;
        $results = [];

        if ($only !== 'dividends') {
            $issSource = $this->source(self::SOURCE_ISS);
            $results['prices_daily'] = $this->run($issSource, 'prices_daily', $ticker, $from, $till,
                function (int $run) use ($ticker, $from, $till, $incremental, $issSource, &$listing): array {
                    $listing = $this->listing($ticker);
                    $start = max($listing->history_from, $from ?? $listing->history_from);
                    if ($incremental) {
                        $previous = DB::table('prices_daily')->where([
                            'source_id' => $issSource, 'instrument_listing_id' => $listing->id,
                        ])->max('trade_date');
                        if ($previous !== null) {
                            $start = max($start, (new DateTimeImmutable(min($previous, $till)))->modify('-7 days')->format('Y-m-d'));
                        }
                    }
                    $end = min($till, $listing->history_till);
                    DB::table('import_runs')->where('id', $run)->update([
                        'scope' => $this->json(['ticker' => $ticker, 'board' => 'TQBR', 'from' => $start, 'till' => $end]),
                    ]);

                    $rows = [];
                    if ($start <= $end) {
                        foreach (\issCandlePages($ticker, $start, $end, \issRows(...)) as $page) {
                            foreach ($page as $raw) {
                                $day = \isoDate(substr($raw['begin'], 0, 10));
                                if ($day < $start || $day > $end) {
                                    throw new RuntimeException("ISS вернул свечу вне диапазона: {$day}.");
                                }
                                $record = ['trade_date' => $day];
                                foreach (['open', 'high', 'low', 'close', 'volume'] as $field) {
                                    $value = $raw[$field] ?? null;
                                    if (! is_numeric($value) && ! ($field === 'volume' && $value === null)) {
                                        throw new RuntimeException("ISS: некорректное поле {$field} на {$day}.");
                                    }
                                    $record[$field] = $value === null ? null : (string) $value;
                                }
                                $this->add($rows, $this->key($listing->id, $day), $record, $raw);
                            }
                        }
                    }

                    return $this->save($run, $issSource, 'prices_daily', $rows,
                        ['instrument_listing_id' => $listing->id], 'trade_date',
                        'https://iss.moex.com/iss/engines/stock/markets/shares/boards/TQBR/securities/'.$ticker.'/candles.json');
                });
        }

        if ($only !== 'prices') {
            $dividendSource = $this->source(self::SOURCE_INVESTMINT);
            $dividendFrom = $from ?? '1900-01-01';
            $results['dividends'] = $this->run($dividendSource, 'dividends', $ticker, $dividendFrom, $till,
                function (int $run) use ($ticker, $dividendFrom, $till, $dividendSource, $only, &$listing): array {
                    $listing ??= ($only === 'dividends' ? $this->activeDividendListing($ticker) : null)
                        ?? $this->listing($ticker);
                    $client = new \InvestmintDividends(\postMcpJson(...));
                    $rows = [];
                    foreach ($client->dividends($ticker, $dividendFrom, $till) as $entry) {
                        $raw = $entry['raw'];
                        $period = trim((string) ($raw['period'] ?? ''));
                        $key = $this->key($listing->isin, $entry['registryclosedate'], $entry['currencyid'], $period);
                        $this->add($rows, $key, [
                            'external_key' => $key,
                            'period' => $period !== '' ? $period : null,
                            'record_date' => $entry['registryclosedate'],
                            'last_buy_date' => $entry['last_buy'] ?: null,
                            'amount' => (string) $raw['amount'],
                            'currency' => $entry['currencyid'],
                            'status' => 'official',
                        ], $raw);
                    }

                    return $this->save($run, $dividendSource, 'dividends', $rows,
                        ['instrument_id' => $listing->instrument_id], 'external_key',
                        'https://investmint.ru/'.strtolower($ticker).'/divs/');
                });
        }

        return $results;
    }

    private function importUpcoming(string $ticker, ?string $from, string $till, ?array $payload): array
    {
        $from ??= now('Europe/Moscow')->toDateString();
        $source = $this->source(self::SOURCE_UPCOMING);

        return $this->run($source, 'dividends_upcoming', $ticker, $from, $till,
            function (int $run) use ($ticker, $from, $till, $source, $payload): array {
                $client = new \InvestmintDividends(\postMcpJson(...));
                $entry = $client->upcoming($ticker, $payload);
                $rows = [];
                $url = 'https://investmint.ru/'.strtolower($ticker).'/divs/';
                if ($entry === null || $entry['record_date'] < $from || $entry['record_date'] > $till) {
                    return $this->save($run, $source, 'dividends', $rows, [], 'external_key', $url);
                }

                $listing = $this->listing($ticker);
                $key = $this->key($listing->isin, $entry['record_date'], 'RUB');
                $this->add($rows, $key, [
                    'external_key' => $key,
                    'period' => $entry['period'],
                    'record_date' => $entry['record_date'],
                    'amount' => (string) $entry['amount'],
                    'currency' => 'RUB',
                    'status' => 'announced',
                ], $entry['raw']);

                return $this->save($run, $source, 'dividends', $rows,
                    ['instrument_id' => $listing->instrument_id], 'external_key', $entry['source'] ?? $url);
            }, ['replay' => $payload !== null]);
    }

    private function source(array $source): int
    {
        // The lock in the command serializes the imports. The upsert also protects other writers.
        DB::table('sources')->upsert([$source + ['created_at' => now(), 'updated_at' => now()]], ['code'], ['name', 'base_url']);

        return (int) DB::table('sources')->where('code', $source['code'])->value('id');
    }

    private function activeDividendListing(string $ticker): ?object
    {
        return DB::table('instrument_listings as listing')
            ->join('instruments as instrument', 'instrument.id', '=', 'listing.instrument_id')
            ->where(['listing.exchange' => 'MOEX', 'listing.board' => 'TQBR', 'listing.ticker' => $ticker])
            ->whereNull('listing.valid_to')
            ->where('listing.valid_from', '<=', now('Europe/Moscow')->toDateString())
            ->whereNotNull('instrument.isin')
            ->first(['listing.instrument_id', 'instrument.isin']);
    }

    private function listing(string $ticker): object
    {
        $instrument = collect(\issRows('/securities.json', 'securities', ['q' => $ticker]))->firstWhere('secid', $ticker);
        $board = collect(\issRows("/securities/{$ticker}.json", 'boards'))->firstWhere('boardid', 'TQBR');
        if (empty($instrument['isin']) || empty($instrument['emitent_title']) ||
            empty($board['listed_from']) || empty($board['history_from']) || empty($board['history_till']) ||
            empty($board['currencyid']) || empty($instrument['type']) || empty($instrument['name'])) {
            throw new RuntimeException("ISS: нет однозначной карточки выпуска или истории TQBR для {$ticker}.");
        }

        return DB::transaction(function () use ($ticker, $instrument, $board): object {
            $now = now();
            $isin = $instrument['isin'];
            $inn = $instrument['emitent_inn'] ?? null;
            $company = ['name' => $instrument['emitent_title'], 'created_at' => $now, 'updated_at' => $now];
            if ($inn !== null && $inn !== '') {
                DB::table('companies')->upsert([$company + ['inn' => $inn]], ['inn'], ['name']);
                $issuer = DB::table('companies')->where('inn', $inn)->value('id');
            } else {
                $issuer = DB::table('instruments')->where('isin', $isin)->value('company_id')
                    ?? DB::table('companies')->insertGetId($company);
            }

            DB::table('instruments')->upsert([[
                'isin' => $isin, 'company_id' => $issuer, 'name' => $instrument['name'], 'kind' => $instrument['type'],
                'created_at' => $now, 'updated_at' => $now,
            ]], ['isin'], ['name']);
            $issue = DB::table('instruments')->where('isin', $isin)->first();
            if ((int) $issue->company_id !== (int) $issuer) {
                throw new RuntimeException("ISS: другой эмитент для известного ISIN {$isin}.");
            }

            $key = ['exchange' => 'MOEX', 'board' => 'TQBR', 'ticker' => $ticker, 'valid_from' => \isoDate($board['listed_from'])];
            $row = DB::table('instrument_listings')->where($key)->first();
            if ($row !== null && ((int) $row->instrument_id !== (int) $issue->id || $row->currency !== $board['currencyid'])) {
                throw new RuntimeException("ISS: противоречие для существующего листинга {$ticker}.");
            }
            $id = $row->id ?? DB::table('instrument_listings')->insertGetId($key + [
                'instrument_id' => $issue->id, 'currency' => $board['currencyid'],
                'valid_to' => empty($board['is_traded']) ? \isoDate($board['listed_till']) : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            return (object) [
                'id' => $id, 'instrument_id' => $issue->id, 'isin' => $isin,
                'history_from' => \isoDate($board['history_from']), 'history_till' => \isoDate($board['history_till']),
            ];
        });
    }

    private function run(int $source, string $dataset, string $ticker, ?string $from, string $till, callable $execute, array $context = []): array
    {
        $id = DB::table('import_runs')->insertGetId([
            'source_id' => $source, 'dataset' => $dataset,
            'scope' => $this->json(['ticker' => $ticker, 'from' => $from, 'till' => $till] + $context),
            'status' => 'running',
        ]);

        try {
            $counts = $execute($id);
        } catch (Throwable $exception) {
            $error = $exception instanceof RuntimeException && ! $exception instanceof QueryException
                ? $exception->getMessage() : 'Ошибка обработки данных ('.class_basename($exception).').';
            DB::table('import_runs')->where('id', $id)->update([
                'status' => 'failed', 'finished_at' => DB::raw('CURRENT_TIMESTAMP'), 'error' => $error,
            ]);

            return ['run' => $id, 'status' => 'failed', 'error' => $error];
        }

        return ['run' => $id, 'status' => 'succeeded'] + $counts;
    }

    private function key(int|string ...$parts): string
    {
        return implode(':', $parts);
    }

    private function add(array &$rows, string $key, array $data, array $raw): void
    {
        $payload = $this->json($raw);
        $hash = hash('sha256', $payload);
        if (isset($rows[$key]) && $rows[$key]['hash'] !== $hash) {
            throw new RuntimeException("Две разные записи для ключа {$key}; требуется сверка источника.");
        }
        $rows[$key] = ['data' => $data, 'payload' => $payload, 'hash' => $hash];
    }

    private function save(int $run, int $source, string $table, array $rows, array $scope, string $keyColumn, string $url): array
    {
        return DB::transaction(function () use ($run, $source, $table, $rows, $scope, $keyColumn, $url): array {
            $now = now();
            $counts = ['received' => count($rows), 'inserted' => 0, 'updated' => 0, 'unchanged' => 0];
            foreach (array_chunk($rows, 250, true) as $chunk) {
                $rawRecords = [];
                foreach ($chunk as $key => $row) {
                    $rawRecords[] = [
                        'source_id' => $source, 'import_run_id' => $run, 'dataset' => $table, 'external_key' => $key,
                        'source_url' => $url, 'payload_hash' => $row['hash'], 'raw_payload' => $row['payload'],
                        'fetched_at' => $now,
                    ];
                }
                DB::table('source_records')->insertOrIgnore($rawRecords);
                $versions = DB::table('source_records')->where(['source_id' => $source, 'dataset' => $table])
                    ->whereIn('external_key', array_keys($chunk))->get()->keyBy(
                        static fn (object $version): string => $version->external_key.':'.$version->payload_hash,
                    );
                $existing = DB::table($table)->where($scope + ['source_id' => $source])
                    ->whereIn($keyColumn, array_column(array_column($chunk, 'data'), $keyColumn))
                    ->get()->keyBy($keyColumn);

                $pending = [];
                $changes = [];
                foreach ($chunk as $key => $row) {
                    $version = $versions[$key.':'.$row['hash']];
                    $old = $existing[$row['data'][$keyColumn]] ?? null;
                    if ($old !== null && (int) $old->source_record_id === (int) $version->id) {
                        $counts['unchanged']++;

                        continue;
                    }
                    $data = $scope + ['source_id' => $source, 'source_record_id' => $version->id] + $row['data'];
                    $pending[] = $data + ['created_at' => $now, 'updated_at' => $now];
                    if ($old === null) {
                        $counts['inserted']++;

                        continue;
                    }
                    $counts['updated']++;
                    $changes[] = [
                        'entity_type' => $table, 'entity_id' => $old->id, 'source_record_id' => $version->id,
                        'old_value' => $this->json(array_intersect_key((array) $old, $data)), 'new_value' => $this->json($data),
                        'changed_at' => $now,
                    ];
                }
                if ($pending !== []) {
                    $unique = $table === 'prices_daily' ? ['instrument_listing_id', 'trade_date', 'source_id'] : ['source_id', 'external_key'];
                    $columns = array_diff(array_keys($pending[0]), [...$unique, 'created_at']);
                    DB::table($table)->upsert($pending, $unique, array_values($columns));
                }
                if ($changes !== []) {
                    DB::table('change_history')->insert($changes);
                }
            }

            DB::table('import_runs')->where('id', $run)->update([
                'status' => 'succeeded', 'finished_at' => DB::raw('CURRENT_TIMESTAMP'), 'counts' => $this->json($counts),
            ]);

            return $counts;
        });
    }

    private function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }
}
