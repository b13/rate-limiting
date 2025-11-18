<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "rate_limiting" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RateLimiting\Middleware;

use B13\RateLimiting\Service\RateLimiterService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\RateLimiter\RequestRateLimitedException;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\HttpUtility;

/**
 * Middleware for rate limiting frontend requests based on site configuration
 *
 * This middleware:
 * - Checks rate limits based on site settings
 * - Can filter by URL patterns (e.g., "tx_solr")
 * - Can filter by HTTP method (e.g., POST)
 * - Can mask IP addresses to group requests
 * - Uses TYPO3 Caching Framework for storage
 *
 * @internal
 */
class RateLimitingMiddleware implements MiddlewareInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly RateLimiterService $rateLimiterService
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $site = $request->getAttribute('site');

        // Only process if we have a site
        if (!$site instanceof Site) {
            return $handler->handle($request);
        }

        $rateLimiter = $this->rateLimiterService->createRateLimiter($request, $site);

        // If no rate limiter is configured or applicable, continue
        if ($rateLimiter === null) {
            return $handler->handle($request);
        }

        // Consume one token from the rate limiter
        $limit = $rateLimiter->consume();

        if (!$limit->isAccepted()) {
            $normalizedParams = $request->getAttribute('normalizedParams');
            $remoteAddress = $normalizedParams?->getRemoteAddress() ?? 'unknown';

            $this->logger?->warning(
                'Rate limit exceeded for request',
                [
                    'ipAddress' => $remoteAddress,
                    'uri' => (string)$request->getUri(),
                    'method' => $request->getMethod(),
                    'site' => $site->getIdentifier(),
                ]
            );

            $dateformat = $GLOBALS['TYPO3_CONF_VARS']['SYS']['ddmmyy'] . ' ' . $GLOBALS['TYPO3_CONF_VARS']['SYS']['hhmm'];
            $lockedUntil = $limit->getRetryAfter()->getTimestamp() > 0
                ? ' until ' . date($dateformat, $limit->getRetryAfter()->getTimestamp())
                : '';

            throw new RequestRateLimitedException(
                HttpUtility::HTTP_STATUS_429,
                'Too many requests. Please try again later' . $lockedUntil . '.',
                'Request Rate Limited',
                1732000000
            );
        }

        return $handler->handle($request);
    }
}
