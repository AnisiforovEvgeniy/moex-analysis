<?php

namespace App\Services;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\XPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class BigCapitalCompanyProfit
{
    public const CATALOG_URL = 'https://bigcapital.org/moex/';

    /** @return array<string, string> */
    public function ifrsCatalog(): array
    {
        try {
            $response = $this->request()->accept('text/html')->get(self::CATALOG_URL);
        } catch (ConnectionException) {
            throw new RuntimeException('Каталог BigCapital недоступен.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Каталог BigCapital: HTTP '.$response->status().'.');
        }

        $document = HTMLDocument::createFromString($response->body(), LIBXML_NOERROR | \Dom\HTML_NO_DEFAULT_NS, 'UTF-8');
        $xpath = new XPath($document);
        $companies = [];

        foreach ($xpath->query('//table//tr[td[last()][normalize-space(.) = "IFRS"]]/td[1]/a') as $link) {
            if (! $link instanceof Element || ! preg_match('~\A/moex/([a-z0-9][a-z0-9._-]{0,35})/\z~', $link->getAttribute('href'), $slug)) {
                continue;
            }

            $ticker = strtoupper(trim($link->parentNode->nextElementSibling?->textContent ?? ''));
            if (preg_match('/\A[A-Z0-9][A-Z0-9._-]{0,35}\z/', $ticker)) {
                $companies[$ticker] = $slug[1];
            }
        }

        if ($companies === []) {
            throw new RuntimeException('В каталоге BigCapital не удалось определить компании с отчётностью МСФО.');
        }

        return $companies;
    }

    public function sourceUrl(string $slug): string
    {
        return self::CATALOG_URL.rawurlencode($slug).'/';
    }

    /** @return array{status: string, error: ?string, points: list<array{year: int, netProfitRub: float}>} */
    public function annualHistory(string $slug): array
    {
        try {
            $response = $this->request()->acceptJson()
                ->get('https://bigcapital.org/data/moex/'.rawurlencode($slug).'.json');
        } catch (ConnectionException) {
            return ['status' => 'unavailable', 'error' => 'Не удалось установить соединение с BigCapital.', 'points' => []];
        }

        if ($response->notFound()) {
            return ['status' => 'missing', 'error' => null, 'points' => []];
        }

        if (! $response->successful()) {
            return ['status' => 'unavailable', 'error' => 'BigCapital: HTTP '.$response->status().'.', 'points' => []];
        }

        $years = $response->json('y');
        $profits = $response->json('ni');
        $invalid = ['status' => 'unavailable', 'error' => 'Неожиданный формат годовых данных BigCapital.', 'points' => []];
        if (! is_array($years) || ! is_array($profits) || ! array_is_list($years) || ! array_is_list($profits)
            || count($years) !== count($profits)) {
            return $invalid;
        }

        $lastYear = now('Europe/Moscow')->year - 1;
        $points = [];
        $previousYear = 1899;
        foreach ($years as $index => $year) {
            $profit = $profits[$index];
            if (! is_int($year) || $year <= $previousYear || $year > 2100
                || ($profit !== null && ((! is_int($profit) && ! is_float($profit)) || ! is_finite($profit)))) {
                return $invalid;
            }
            $previousYear = $year;

            if ($year <= $lastYear && $profit !== null) {
                $points[] = ['year' => $year, 'netProfitRub' => round($profit * 1_000_000, 2)];
            }
        }

        return ['status' => $points === [] ? 'missing' : 'available', 'error' => null, 'points' => $points];
    }

    private function request(): PendingRequest
    {
        $request = Http::withoutRedirecting()->connectTimeout(4)->timeout(12);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $request->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }

        return $request;
    }
}
