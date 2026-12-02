<?php

namespace App\Services\SocialMedia;

use RuntimeException;

class MetaApiException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly bool $uncertain = false
    ) {
        parent::__construct($message);
    }
}
