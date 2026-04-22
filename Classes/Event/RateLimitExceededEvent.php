<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "rate_limiting" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RateLimiting\Event;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Dispatched when a rate limit is exceeded, before the log entry is written.
 * Listeners may call addLogField() to enrich the stored record.
 */
final class RateLimitExceededEvent
{
    private array $logData;

    public function __construct(
        private readonly ServerRequestInterface $request,
        array $logData,
    ) {
        $this->logData = $logData;
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->request;
    }

    public function getLogData(): array
    {
        return $this->logData;
    }

    public function addLogField(string $key, mixed $value): void
    {
        $this->logData[$key] = $value;
    }
}
