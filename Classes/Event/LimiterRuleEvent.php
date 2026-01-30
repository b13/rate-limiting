<?php

declare(strict_types=1);

namespace B13\RateLimiting\Event;

/*
 * This file is part of TYPO3 CMS-based extension "rate_limiting" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use Psr\Http\Message\ServerRequestInterface;

class LimiterRuleEvent
{
    public function __construct(
        protected readonly ServerRequestInterface $request,
        protected bool $shouldLimit = true,
    ) {
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->request;
    }

    public function setShouldLimit(bool $shouldLimit): void
    {
        $this->shouldLimit = $shouldLimit;
    }

    public function getShouldLimit(): bool
    {
        return $this->shouldLimit;
    }
}
