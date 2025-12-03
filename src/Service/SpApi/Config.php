<?php

declare(strict_types=1);

namespace App\Service\SpApi;

readonly class Config
{
    public function __construct(
        public string $host,
        public string $region,
        public string $awsAccessKeyId,
        public string $awsSecretAccessKey,
        public ?string $awsSessionToken,
        public string $lwaClientId,
        public string $lwaClientSecret,
        public ?string $lwaRefreshToken,
        public ?string $lwaScope,
        public string $userAgent = 'pk1z-SPAPI-Client/1.0',
    ) {
    }

    public static function fromEnv(): self
    {
        $host = getenv('SPAPI_HOST') ?: 'sandbox.sellingpartnerapi-na.amazon.com';
        $region = getenv('SPAPI_REGION') ?: 'us-east-1';
        $awsId = getenv('AWS_ACCESS_KEY_ID') ?: '';
        $awsSecret = getenv('AWS_SECRET_ACCESS_KEY') ?: '';
        $awsToken = getenv('AWS_SESSION_TOKEN') ?: null;
        $lwaId = getenv('LWA_CLIENT_ID') ?: '';
        $lwaSecret = getenv('LWA_CLIENT_SECRET') ?: '';
        $lwaRefresh = getenv('LWA_REFRESH_TOKEN') ?: null;
        $lwaScope = getenv('LWA_SCOPE') ?: null;
        $ua = getenv('SPAPI_USER_AGENT') ?: 'Valigara-SPAPI-Client/1.0';

        return new self(
            host: $host,
            region: $region,
            awsAccessKeyId: $awsId,
            awsSecretAccessKey: $awsSecret,
            awsSessionToken: $awsToken,
            lwaClientId: $lwaId,
            lwaClientSecret: $lwaSecret,
            lwaRefreshToken: $lwaRefresh,
            lwaScope: $lwaScope,
            userAgent: $ua,
        );
    }
}
