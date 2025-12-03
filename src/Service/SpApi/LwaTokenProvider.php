<?php

declare(strict_types=1);

namespace App\Service\SpApi;

use RuntimeException;

class LwaTokenProvider
{
    private const API_URL = 'https://api.amazon.com/auth/o2/token';
    public function __construct(private readonly Config $cfg)
    {
    }

    private ?string $accessToken = null;
    private int $expiresAt = 0;

    public function getAccessToken(): string
    {
        $now = time();
        if ($this->accessToken && $now < $this->expiresAt - 30) {
            return $this->accessToken;
        }

        return $this->refresh();
    }

    private function refresh(): string
    {
        $postFields = [
            'client_id' => $this->cfg->lwaClientId,
            'client_secret' => $this->cfg->lwaClientSecret,
        ];

        if (!empty($this->cfg->lwaRefreshToken)) {
            $postFields['grant_type'] = 'refresh_token';
            $postFields['refresh_token'] = $this->cfg->lwaRefreshToken;
        } else {
            $postFields['grant_type'] = 'client_credentials';
            if (!empty($this->cfg->lwaScope)) {
                $postFields['scope'] = $this->cfg->lwaScope;
            }
        }

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postFields),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded;charset=UTF-8',
                'User-Agent: ' . $this->cfg->userAgent,
            ],
        ]);
        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('LWA token request failed: ' . $err);
        }
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);
        if ($code < 200 || $code >= 300) {
            $msg = is_array($data) ? json_encode($data) : (string)$response;
            throw new RuntimeException('LWA token error (' . $code . '): ' . $msg);
        }
        if (!is_array($data) || empty($data['access_token'])) {
            throw new RuntimeException('Invalid LWA token response');
        }
        $this->accessToken = (string)$data['access_token'];
        $expiresIn = (int)($data['expires_in'] ?? 3600);
        $this->expiresAt = time() + $expiresIn;

        return $this->accessToken;
    }
}
