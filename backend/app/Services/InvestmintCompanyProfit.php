<?php

namespace App\Services;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\XPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class InvestmintCompanyProfit
{
    public function sourceUrl(string $ticker): string
    {
        return 'https://investmint.ru/'.rawurlencode(strtolower($ticker)).'/reports/';
    }

    /** @return array{status: string, error: ?string, points: list<array{year: int, netProfitRub: ?float}>} */
    public function annualHistory(string $ticker): array
    {
        $lastYear = now('Europe/Moscow')->year - 1;
        [$status, $values, $error] = $this->loadHistory($this->sourceUrl($ticker), $lastYear);
        $firstYear = min([$lastYear - 4, ...array_keys($values)]);
        $points = array_map(static fn (int $year): array => [
            'year' => $year,
            'netProfitRub' => $values[$year] ?? null,
        ], range($firstYear, $lastYear));

        return ['status' => $status, 'error' => $error, 'points' => $points];
    }

    /** @return array{string, array<int, float>, ?string} */
    private function loadHistory(string $url, int $lastYear): array
    {
        try {
            $response = Http::accept('text/html')->withoutRedirecting()->connectTimeout(3)->timeout(8)->get($url);
        } catch (ConnectionException) {
            return ['unavailable', [], 'Не удалось установить HTTPS-соединение с investmint.ru.'];
        }

        if (! $response->successful()) {
            return [match ($response->status()) {
                401, 403 => 'restricted',
                404 => 'missing',
                default => 'unavailable',
            }, [], 'HTTP '.$response->status()];
        }

        if (trim($response->body()) === '') {
            return ['missing', [], null];
        }

        return [...$this->parseReport($response->body(), $lastYear), null];
    }

    /** @return array{string, array<int, float>} */
    private function parseReport(string $html, int $lastYear): array
    {
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR | \Dom\HTML_NO_DEFAULT_NS, 'UTF-8');
        $xpath = new XPath($document);
        $restricted = false;

        foreach ($xpath->query('//table') as $table) {
            $header = $xpath->query('./thead/tr[1] | ./tbody[1]/tr[1][not(../../thead)]', $table)->item(0);
            if ($header === null) {
                continue;
            }

            $headings = $xpath->query('./th | ./td', $header);
            if ($this->visibleText($xpath, $headings->item(0)) !== 'Показатель') {
                continue;
            }

            $columns = [];
            foreach ($headings as $index => $heading) {
                $label = $this->visibleText($xpath, $heading);
                if (preg_match('/\A\d{4}\z/', $label) && (int) $label >= 1900 && (int) $label <= $lastYear) {
                    $columns[$index] = (int) $label;
                }
            }
            if ($columns === []) {
                continue;
            }

            foreach ($xpath->query('./tbody/tr', $table) as $row) {
                $cells = $xpath->query('./th | ./td', $row);
                if (! in_array($this->visibleText($xpath, $cells->item(0)), ['Чистая прибыль (убыток)', 'Чистая прибыль'], true)
                    || $cells->length !== $headings->length) {
                    continue;
                }

                $values = [];
                foreach ($columns as $index => $year) {
                    $text = $this->visibleText($xpath, $cells->item($index));
                    $restricted = $restricted || str_contains($text, '░');
                    if (preg_match('/\A[−-]?(?:\d+|\d{1,3}(?: \d{3})+)(?:,\d+)?\z/u', $text)) {
                        // The Investmint IFRS report table uses millions of rubles.
                        $values[$year] = (float) str_replace([' ', ',', '−'], ['', '.', '-'], $text) * 1_000_000;
                    }
                }

                if ($values !== []) {
                    return ['available', $values];
                }
            }
        }

        return [$restricted ? 'restricted' : 'missing', []];
    }

    private function visibleText(XPath $xpath, ?Element $cell): string
    {
        if ($cell === null) {
            return '';
        }

        $text = '';
        $hidden = "@hidden or @aria-hidden='true' or contains(concat(' ', normalize-space(@class), ' '), ' hidden ')";
        foreach ($xpath->query(".//text()[not(ancestor::*[$hidden or self::script or self::style or self::template])]", $cell) as $node) {
            $text .= $node->nodeValue;
        }

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
