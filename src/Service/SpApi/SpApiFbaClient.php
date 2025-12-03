<?php

declare(strict_types=1);

namespace App\Service\SpApi;

use App\Dto\CreateFulfillmentOrderRequest;
use App\Dto\GetFulfillmentOrderResponse;
use App\Service\FbaApiClientInterface;
use Override;
use RuntimeException;

class SpApiFbaClient implements FbaApiClientInterface
{
    private readonly Config $cfg;
    private LwaTokenProvider $tokenProvider;
    private Signer $signer;
    private bool $debug;
    private ?string $debugFile;

    public function __construct(Config $cfg)
    {
        $this->cfg = $cfg;
        $this->tokenProvider = new LwaTokenProvider($cfg);
        $this->signer = new Signer(
            region: $cfg->region,
            accessKey: $cfg->awsAccessKeyId,
            secretKey: $cfg->awsSecretAccessKey,
            sessionToken: $cfg->awsSessionToken,
        );
        $this->debug = (bool) (getenv('SPAPI_DEBUG') ?: false);
        $this->debugFile = getenv('SPAPI_LOG_FILE') ?: (getenv('SPAPI_DEBUG_FILE') ?: null);
    }

    #[Override]
    public function createFulfillmentOrder(CreateFulfillmentOrderRequest $request): void
    {
        $path = '/fba/outbound/2020-07-01/fulfillmentOrders';
        $this->request('POST', $path, $request->toArray());
    }

    #[Override]
    public function getFulfillmentOrder(string $sellerFulfillmentOrderId): GetFulfillmentOrderResponse
    {
        $path = '/fba/outbound/2020-07-01/fulfillmentOrders/' . rawurlencode($sellerFulfillmentOrderId);
        $json = $this->request('GET', $path, null);
        $arr = is_array($json) ? $json : [];

        return GetFulfillmentOrderResponse::fromArray($arr);
    }

    #[Override]
    public function isSandbox(): bool
    {
        return str_starts_with($this->cfg->host, 'sandbox.');
    }

    #[Override]
    public function setFulfillmentOrderStatusShipped(string $sellerFulfillmentOrderId): void
    {
        if (!$this->isSandbox()) {
            // In non-sandbox environments, do nothing to avoid unintended side-effects.
            return;
        }

        $path = '/fba/outbound/2020-07-01/fulfillmentOrders/' . rawurlencode($sellerFulfillmentOrderId) . '/status';
        // In SP-API sandbox, emulate lifecycle: Planning -> Processing -> Complete.
        // Tracking becomes available only after moving to Complete.
        $statuses = ['Planning', 'Processing', 'Complete'];
        foreach ($statuses as $status) {
            $this->request('PUT', $path, ['fulfillmentOrderStatus' => $status]);
            // Give the sandbox a moment to apply each transition.
            usleep(100 * 1000); // 100ms
        }
    }

    /**
     * @param string $method
     * @param string $path
     * @param array<string,mixed>|null $body
     * @return array<string,mixed>|null
     */
    private function request(string $method, string $path, ?array $body)
    {
        $scheme = 'https://';
        $host = $this->cfg->host;
        $uri = $path;

        $payload = $body !== null ? json_encode($body, JSON_UNESCAPED_SLASHES) : '';
        if ($payload === false) {
            throw new RuntimeException('Failed to encode request body');
        }

        $accessToken = $this->tokenProvider->getAccessToken();

        $baseHeaders = [
            'content-type' => 'application/json',
            'accept' => 'application/json',
            'x-amz-access-token' => $accessToken,
            'x-amz-user-agent' => $this->cfg->userAgent,
            'user-agent' => $this->cfg->userAgent,
        ];
        $sigHeaders = $this->signer->sign($method, $host, $uri, (string)$payload, $baseHeaders);

        $headers = array_merge($baseHeaders, $sigHeaders);

        $headerLines = [];
        foreach ($headers as $k => $v) {
            $headerLines[] = self::normalizeHeaderName($k) . ': ' . $v;
        }

        $url = $scheme . $host . $uri;

        $attempts = 0;
        $maxAttempts = 3;
        $lastErr = null;
        do {
            $attempts++;
            $ch = curl_init($url);
            $respHeaders = [];
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HEADERFUNCTION => function ($curl, $header) use (&$respHeaders) {
                    $len = strlen($header);
                    $parts = explode(':', $header, 2);
                    if (count($parts) === 2) {
                        $name = strtolower(trim($parts[0]));
                        $value = trim($parts[1]);
                        $respHeaders[$name] = $value;
                    }

                    return $len;
                },
                CURLOPT_TIMEOUT => 30,
            ];
            if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
                $opts[CURLOPT_POSTFIELDS] = $payload;
            }

            if ($this->debug) {
                $dbgHeaders = $this->redactHeaders($headers);
                $prettyBody = $this->prettyJson($payload);
                $line = '[SPAPI] Request ' . $method . ' ' . $url . ' headers=' . json_encode($dbgHeaders) . ' body=' . $prettyBody;
                error_log($line);
                $this->writeMarkdownLog(
                    "Request",
                    [
                        'method' => $method,
                        'url' => $url,
                        'headers' => $dbgHeaders,
                        'body' => $this->decodeJson((string)$payload),
                    ],
                );
            }

            curl_setopt_array($ch, $opts);
            $response = curl_exec($ch);
            if ($response === false) {
                $err = curl_error($ch);
                curl_close($ch);
                $lastErr = new RuntimeException('SP-API request failed: ' . $err);
                break;
            }
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $data = $response !== '' ? json_decode($response, true) : null;
            if ($this->debug) {
                $prettyResp = $this->prettyJson((string)$response);
                error_log('[SPAPI] Response status=' . $code . ' headers=' . json_encode($respHeaders) . ' body=' . $prettyResp);
                $this->writeMarkdownLog(
                    "Response",
                    [
                        'status' => $code,
                        'headers' => $respHeaders,
                        'body' => $this->decodeJson((string)$response),
                    ],
                );
            }

            if ($code >= 500 && $code < 600 && $attempts < $maxAttempts) {
                usleep((int)(2 ** ($attempts - 1) * 250_000));
                continue;
            }

            if ($code < 200 || $code >= 300) {
                $msg = is_array($data) ? json_encode($data) : (string)$response;
                throw new RuntimeException('SP-API error (' . $code . '): ' . $msg);
            }

            return $data;
        } while ($attempts < $maxAttempts);

        if ($lastErr) {
            throw $lastErr;
        }
        throw new RuntimeException('SP-API request failed');
    }

    private function redactHeaders(array $headers): array
    {
        $h = $headers;
        if (isset($h['x-amz-access-token'])) {
            $h['x-amz-access-token'] = substr((string)$h['x-amz-access-token'], 0, 5) . '…redacted';
        }
        if (isset($h['Authorization'])) {
            $h['Authorization'] = '…sigv4-redacted';
        }

        return $h;
    }

    private function prettyJson(string $s): string
    {
        if ($s === '') {
            return '';
        }
        $j = json_decode($s, true);
        if ($j === null && json_last_error() !== JSON_ERROR_NONE) {
            return $s;
        }

        return json_encode($j, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    private function decodeJson(string $s): mixed
    {
        if ($s === '') {
            return null;
        }
        $j = json_decode($s, true);

        return $j === null && json_last_error() !== JSON_ERROR_NONE ? $s : $j;
    }

    private function writeMarkdownLog(string $section, array $data): void
    {
        if (!$this->debugFile) {
            return;
        }
        $ts = gmdate('Y-m-d H:i:s\Z');
        $md = [];
        $md[] = '## ' . $section . ' — ' . $ts;
        if (isset($data['method'], $data['url'])) {
            $md[] = '- Method: ' . $data['method'];
            $md[] = '- URL: `' . $data['url'] . '`';
        }
        if (isset($data['status'])) {
            $md[] = '- Status: ' . $data['status'];
        }
        if (!empty($data['headers'])) {
            $md[] = '- Headers:';
            $md[] = '```json';
            $md[] = json_encode($data['headers'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            $md[] = '```';
        }
        if (array_key_exists('body', $data)) {
            $md[] = '- Body:';
            $md[] = '```json';
            $body = $data['body'];
            if (is_string($body)) {
                $md[] = $body;
            } else {
                $md[] = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            }
            $md[] = '```';
        }
        $md[] = "";
        $content = implode("\n", $md) . "\n";

        @file_put_contents($this->debugFile, $content, FILE_APPEND);
    }

    private static function normalizeHeaderName(string $k): string
    {
        $k = strtolower($k);
        $parts = explode('-', $k);
        $parts = array_map(fn ($p) => ucfirst($p), $parts);

        return implode('-', $parts);
    }
}
