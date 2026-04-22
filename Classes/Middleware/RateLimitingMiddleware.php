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

use B13\RateLimiting\Event\RateLimitExceededEvent;
use B13\RateLimiting\Service\RateLimiterService;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Controller\ErrorPageController;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Error\PageErrorHandler\PageErrorHandlerInterface;
use TYPO3\CMS\Core\Error\PageErrorHandler\PageErrorHandlerNotConfiguredException;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Middleware for rate limiting frontend requests based on site configuration.
 *
 * When a limit is exceeded the request is logged to tx_rate_limiting_log, a
 * RateLimitExceededEvent is dispatched so listeners can enrich the log entry,
 * and a 429 response is returned – using the site's configured error handler
 * for status 429 when available.
 *
 * @internal
 */
class RateLimitingMiddleware implements MiddlewareInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly RateLimiterService $rateLimiterService,
        private readonly ConnectionPool $connectionPool,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $site = $request->getAttribute('site');

        if (!$site instanceof Site) {
            return $handler->handle($request);
        }

        $rateLimiter = $this->rateLimiterService->createRateLimiter($request, $site);

        if ($rateLimiter === null) {
            return $handler->handle($request);
        }

        $limit = $rateLimiter->consume();

        if (!$limit->isAccepted()) {
            $normalizedParams = $request->getAttribute('normalizedParams');
            $this->logger?->warning('Rate limit exceeded for request', [
                'ipAddress' => $normalizedParams?->getRemoteAddress() ?? 'unknown',
                'uri' => (string)$request->getUri(),
                'method' => $request->getMethod(),
                'site' => $site->getIdentifier(),
            ]);
            return $this->handleRateLimitExceeded($request, $site);
        }

        return $handler->handle($request);
    }

    protected function handleRateLimitExceeded(ServerRequestInterface $request, Site $site): ResponseInterface
    {
        $loggingEnabled = (bool)($site->getSettings()->get('rateLimiting.logging') ?? false);

        if ($loggingEnabled) {
            $normalizedParams = $request->getAttribute('normalizedParams') ?? NormalizedParams::createFromRequest($request);
            $now = new \DateTimeImmutable();

            $logData = [
                'ip' => $normalizedParams->getRemoteAddress(),
                'timestamp' => $now->getTimestamp(),
                'time' => $now->format('Y-m-d H:i:s'),
                'domain' => $request->getUri()->getHost(),
                'query' => json_encode($request->getQueryParams()),
                'user_agent' => $normalizedParams->getHttpUserAgent(),
            ];

            $event = new RateLimitExceededEvent($request, $logData);
            $this->eventDispatcher->dispatch($event);

            $this->connectionPool
                ->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME)
                ->insert('tx_rate_limiting_log', $event->getLogData());
        }

        $errorHandler = $this->getErrorHandlerFromSite($request, 429);
        if ($errorHandler !== null) {
            return $errorHandler->handlePageError($request, 'Rate Limited');
        }

        if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return new JsonResponse(['reason' => 'Too many requests'], 429);
        }

        $content = GeneralUtility::makeInstance(ErrorPageController::class)->errorAction(
            'Rate Limited',
            'Too Many Requests',
            0,
            429
        );
        return new HtmlResponse($content, 429);
    }

    protected function getErrorHandlerFromSite(ServerRequestInterface $request, int $statusCode): ?PageErrorHandlerInterface
    {
        $site = $request->getAttribute('site');
        if ($site instanceof Site) {
            try {
                return $site->getErrorHandler($statusCode);
            } catch (PageErrorHandlerNotConfiguredException) {
            }
        }
        return null;
    }
}
