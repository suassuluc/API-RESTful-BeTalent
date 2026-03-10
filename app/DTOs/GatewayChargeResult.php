<?php

namespace App\DTOs;

final readonly class GatewayChargeResult
{
    public function __construct(
        public bool $success,
        public ?string $externalId = null,
        public ?string $errorMessage = null,
    ) {}

    public static function success(string $externalId): self
    {
        return new self(success: true, externalId: $externalId);
    }

    public static function failure(string $message): self
    {
        return new self(success: false, errorMessage: $message);
    }
}
