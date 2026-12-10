<?php

namespace App\Services;

use RuntimeException;

/**
 * Typed failure of a marketplace API call.
 *
 * $unreachable = transport/server problem (retry makes sense, caches keep
 * the market usable) — anything else is a business rejection (invalid
 * license, duplicate purchase, ...) that should be shown as-is.
 */
class PackageApiException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $unreachable = false)
    {
        parent::__construct($message);
    }
}
