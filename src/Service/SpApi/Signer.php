<?php

declare(strict_types=1);

namespace App\Service\SpApi;

readonly class Signer
{
    public function __construct(
        private string $region,
        private string $accessKey,
        private string $secretKey,
        private ?string $sessionToken = null,
        private string $service = 'execute-api',
    ) {
    }

    public function sign(string $method, string $host, string $uri, string $payload = '', array $headers = []): array
    {
        $t = time();
        $amzDate = gmdate('Ymd\THis\Z', $t);
        $dateStamp = gmdate('Ymd', $t);

        $canonHeaders = [];
        foreach ($headers as $k => $v) {
            $canonHeaders[strtolower($k)] = trim((string)$v);
        }
        $canonHeaders['host'] = $host;
        $canonHeaders['x-amz-date'] = $amzDate;
        if ($this->sessionToken) {
            $canonHeaders['x-amz-security-token'] = $this->sessionToken;
        }

        $path = $uri;
        $qs = '';
        if (false !== $qpos = strpos($uri, '?')) {
            $path = substr($uri, 0, $qpos);
            $qs = substr($uri, $qpos + 1);
        }
        $canonUri = self::uriEncode($path);
        $canonQuery = self::canonicalQueryString($qs);

        ksort($canonHeaders);
        $canonHeadersStr = '';
        $signedHeaders = [];
        foreach ($canonHeaders as $k => $v) {
            $canonHeadersStr .= $k . ':' . preg_replace('/\s+/', ' ', $v) . "\n";
            $signedHeaders[] = $k;
        }
        $signedHeadersStr = implode(';', $signedHeaders);

        $payloadHash = hash('sha256', $payload);
        $canonicalRequest = implode("\n", [
            strtoupper($method),
            $canonUri,
            $canonQuery,
            $canonHeadersStr,
            $signedHeadersStr,
            $payloadHash,
        ]);

        $algorithm = 'AWS4-HMAC-SHA256';
        $credentialScope = $dateStamp . '/' . $this->region . '/' . $this->service . '/aws4_request';
        $stringToSign = implode("\n", [
            $algorithm,
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $signingKey = $this->getSignatureKey($this->secretKey, $dateStamp, $this->region, $this->service);
        $signature = hash_hmac('sha256', $stringToSign, $signingKey);

        $authorizationHeader = $algorithm
            . ' Credential=' . $this->accessKey . '/' . $credentialScope
            . ', SignedHeaders=' . $signedHeadersStr
            . ', Signature=' . $signature;

        $result = [
            'host' => $host,
            'x-amz-date' => $amzDate,
            'Authorization' => $authorizationHeader,
        ];
        if ($this->sessionToken) {
            $result['x-amz-security-token'] = $this->sessionToken;
        }

        return $result;
    }

    private static function getSignatureKey(string $key, string $dateStamp, string $regionName, string $serviceName): string
    {
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $key, true);
        $kRegion = hash_hmac('sha256', $regionName, $kDate, true);
        $kService = hash_hmac('sha256', $serviceName, $kRegion, true);

        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    private static function uriEncode(string $path): string
    {
        $segments = explode('/', $path);
        $encoded = array_map(fn ($s) => implode('%2F', array_map(fn ($p) => rawurlencode($p), explode('%2F', str_replace('/', '%2F', $s)))), $segments);
        $res = implode('/', $encoded);

        return $res === '' ? '/' : $res;
    }

    private static function canonicalQueryString(string $query): string
    {
        if ($query === '') {
            return '';
        }
        parse_str($query, $params);
        $pairs = [];
        ksort($params);
        foreach ($params as $k => $v) {
            if (is_array($v)) {
                sort($v);
                foreach ($v as $vv) {
                    $pairs[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$vv);
                }
            } else {
                $pairs[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$v);
            }
        }

        return implode('&', $pairs);
    }
}
