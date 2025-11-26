<?php

declare(strict_types=1);

/*
 * This file is part of TYPO3 CMS-based extension "rate_limiting" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

namespace B13\RateLimiting\Service;

use B13\RateLimiting\Event\LimiterRuleEvent;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory as SymfonyRateLimiterFactory;
use TYPO3\CMS\Core\EventDispatcher\EventDispatcher;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\RateLimiter\Storage\CachingFrameworkStorage;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Service class for creating rate limiters based on site configuration
 */
#[Autoconfigure(public: true, shared: false)]
class RateLimiterService
{
    public function __construct(protected readonly EventDispatcher $eventDispatcher)
    {
    }

    public function createRateLimiter(ServerRequestInterface $request, Site $site): ?LimiterInterface
    {
        $settings = $site->getSettings();
        $enabled = (bool)($settings->get('rateLimiting.enabled') ?? false);

        if (!$enabled) {
            return null;
        }

        // get configuration as a plain array, as array subkeys are not correctly returned (at least with TYPO3 12)
        $settingsArray = $settings->get('rateLimiting');
        // Get configuration from site settings
        $limit = (int)($settings->get('rateLimiting.limit') ?? 100);
        $interval = $settings->get('rateLimiting.interval') ?? '1 minute';
        $ipMaskLength = (int)($settings->get('rateLimiting.ipMaskLength') ?? 0);
        $urlPatterns = $settingsArray['urlPatterns'] ?? [];
        $methods = $settings->get('rateLimiting.methods') ?? [];
        $userAgentPatterns = $settings->get('rateLimiting.userAgentPatterns') ?? [];

        // Check if current request matches URL patterns
        if (!empty($urlPatterns) && !$this->matchesUrlPatterns($request, $urlPatterns)) {
            return null;
        }

        // Check if current request matches HTTP methods
        if (!empty($methods) && !$this->matchesHttpMethods($request, $methods)) {
            return null;
        }

        // Check if current request matches User-Agent patterns
        if (!empty($userAgentPatterns) && !$this->matchesUserAgentPatterns($request, $userAgentPatterns)) {
            return null;
        }

        $normalizedParams = $request->getAttribute('normalizedParams') ?? NormalizedParams::createFromRequest($request);
        $remoteIp = $normalizedParams->getRemoteAddress();

        // Apply IP mask if configured
        if ($ipMaskLength > 0) {
            $remoteIp = $this->maskIpAddress($remoteIp, $ipMaskLength);
        }

        $shouldLimit = $this->eventDispatcher->dispatch(
            new LimiterRuleEvent($request)
        )->getShouldLimit();

        if (!$shouldLimit) {
            return null;
        }

        $limiterId = sha1('typo3-rate-limiting-' . $site->getIdentifier());

        $config = [
            'id' => $limiterId,
            'policy' => 'sliding_window',
            'limit' => max($limit, 1),
            'interval' => $interval,
        ];

        $storage = GeneralUtility::makeInstance(CachingFrameworkStorage::class);
        $limiterFactory = new SymfonyRateLimiterFactory($config, $storage);

        $limiter = $limiterFactory->create($remoteIp);
        // a limit of 0 is not allowed, but we can create one with 1 and immediately consume that token as a workaround
        if ($limit === 0) {
            $limiter->consume();
        }
        return $limiter;
    }

    /**
     * Check if the request URL matches any of the configured patterns
     */
    protected function matchesUrlPatterns(ServerRequestInterface $request, array $patterns): bool
    {
        $uri = (string)$request->getUri();
        $queryString = $request->getUri()->getQuery();

        foreach ($patterns as $pattern) {
            // Support simple string matching in URL or query string
            if (str_contains($uri, $pattern) || str_contains($queryString, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the request HTTP method matches configured methods
     */
    protected function matchesHttpMethods(ServerRequestInterface $request, array $methods): bool
    {
        $requestMethod = $request->getMethod();
        return in_array(strtoupper($requestMethod), array_map('strtoupper', $methods), true);
    }

    /**
     * Check if the request User-Agent matches any of the configured patterns
     */
    protected function matchesUserAgentPatterns(ServerRequestInterface $request, array $patterns): bool
    {
        $userAgent = $request->getHeaderLine('User-Agent');

        if (empty($userAgent)) {
            return false;
        }

        foreach ($patterns as $pattern) {
            // Support both simple string matching and wildcard patterns
            if (str_contains($userAgent, $pattern)) {
                return true;
            }
            // Support wildcard matching (e.g., "bot*", "*crawler*")
            if (str_contains($pattern, '*')) {
                $regexPattern = '/^' . str_replace(['\*', '\?'], ['.*', '.'], preg_quote($pattern, '/')) . '$/i';
                if (preg_match($regexPattern, $userAgent)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Mask IP address to the specified number of blocks
     * For IPv4: e.g., 192.168.1.100 with mask 2 -> 192.168.0.0
     * For IPv6: e.g., 2001:db8::1 with mask 3 -> 2001:db8:0::
     */
    protected function maskIpAddress(string $ip, int $blocks): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $blocks = min($blocks, 4);
            for ($i = $blocks; $i < 4; $i++) {
                $parts[$i] = '0';
            }
            return implode('.', $parts);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $ip);
            $blocks = min($blocks, 8);
            for ($i = $blocks; $i < count($parts); $i++) {
                $parts[$i] = '0';
            }
            return implode(':', $parts);
        }

        return $ip;
    }
}
