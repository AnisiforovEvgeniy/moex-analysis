<?php

declare(strict_types=1);

final class McpHttpClient
{
    private const VERSION = '2025-06-18';

    private ?string $session = null;

    private ?string $protocol = null;

    private int $id = 0;

    public function __construct(
        private readonly string $url,
        private readonly Closure $post,
    ) {}

    public function initialize(): void
    {
        $initialized = $this->rpc('initialize', [
            'protocolVersion' => self::VERSION,
            'capabilities' => (object) [],
            'clientInfo' => ['name' => 'moex-dividend-report', 'version' => '1.0'],
        ]);
        $this->protocol = $initialized['protocolVersion'] ?? '';
        if (! in_array($this->protocol, [self::VERSION, '2025-03-26', '2025-11-25'], true)) {
            throw new RuntimeException('Сервер MCP вернул неподдерживаемую версию протокола.');
        }
        $this->rpc('notifications/initialized', [], true);
    }

    public function rpc(string $method, array $params = [], bool $notification = false): array
    {
        $message = ['jsonrpc' => '2.0', 'method' => $method];
        if ($params !== []) {
            $message['params'] = $params;
        }
        if (! $notification) {
            $message['id'] = ++$this->id;
        }
        $headers = [];
        if ($this->protocol !== null) {
            $headers[] = 'MCP-Protocol-Version: '.$this->protocol;
        }
        if ($this->session !== null) {
            $headers[] = 'Mcp-Session-Id: '.$this->session;
        }

        [$body, $responseHeaders] = ($this->post)($this->url, $message, $headers);
        $session = $responseHeaders['mcp-session-id'] ?? null;
        if ($session !== null && preg_match('/\A[\x21-\x7e]+\z/', $session)) {
            $this->session = $session;
        }
        if ($notification) {
            return [];
        }

        $contentType = $responseHeaders['content-type'] ?? '';
        $messages = str_contains($contentType, 'text/event-stream')
            ? self::eventMessages($body)
            : [$body];
        foreach ($messages as $encoded) {
            $reply = json_decode($encoded, true, flags: JSON_THROW_ON_ERROR);
            if (($reply['id'] ?? null) !== $this->id) {
                continue;
            }
            if (! is_array($reply['result'] ?? null)) {
                $code = $reply['error']['code'] ?? 'нет результата';
                throw new RuntimeException("MCP {$method}: ошибка JSON-RPC ({$code}).");
            }

            return $reply['result'];
        }
        throw new RuntimeException("MCP {$method}: сервер не вернул ответ на запрос.");
    }

    private static function eventMessages(string $stream): array
    {
        $messages = [];
        foreach (preg_split('/\r?\n\r?\n/', $stream) as $event) {
            preg_match_all('/^data: ?([^\r\n]*)/m', $event, $lines);
            if ($lines[1] !== []) {
                $messages[] = implode("\n", $lines[1]);
            }
        }

        return $messages;
    }
}

function postMcpJson(string $url, array $message, array $headers): array
{
    $responseHeaders = [];
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($message, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => [...$headers, 'Content-Type: application/json', 'Accept: application/json, text/event-stream'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 35,
        CURLOPT_USERAGENT => 'moex-dividend-report/1.0',
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseHeaders): int {
            if (str_starts_with($line, 'HTTP/')) {
                $responseHeaders = [];
            } elseif (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $responseHeaders[strtolower(trim($key))] = trim($value);
            }

            return strlen($line);
        },
    ]);

    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $target = parse_url($url, PHP_URL_HOST);
    if ($body === false) {
        throw new RuntimeException("MCP {$target}: ".curl_error($curl));
    }
    if ($status === 401 || $status === 403) {
        throw new RuntimeException("MCP {$target}: HTTP {$status}. Проверьте доступность бесплатного API.");
    }
    if ($status < 200 || $status >= 300) {
        throw new RuntimeException("MCP {$target}: HTTP {$status}.");
    }

    return [$body, $responseHeaders];
}
