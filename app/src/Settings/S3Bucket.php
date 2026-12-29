<?php

declare(strict_types=1);

namespace App\Settings;

final readonly class S3Bucket implements MediaStorage
{
    /**
     * @param non-empty-string $name
     */
    private function __construct(
        public string $name,
        public string $region,
        public string $endpoint,
    ) {
    }

    /**
     * @param non-empty-string $name
     * @param string $region Empty for the client's own default
     * @param string $endpoint Of an S3-compatible service other than AWS, such as Cloudflare R2. Empty for AWS
     */
    public static function of(string $name, string $region, string $endpoint): self
    {
        return new self(
            name: $name,
            region: $region,
            endpoint: $endpoint,
        );
    }
}
