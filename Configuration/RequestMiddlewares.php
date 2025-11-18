<?php

return [
    'frontend' => [
        'b13/rate-limiter' => [
            'target' => \B13\RateLimiting\Middleware\RateLimitingMiddleware::class,
            'after' => [
                'typo3/cms-frontend/site',
            ],
            'before' => [
                'typo3/cms-frontend/base-redirect-resolver',
                'typo3/cms-frontend/authentication',
                'typo3/cms-frontend/backend-user-authentication',
                'typo3/cms-frontend/page-resolver',
            ],
        ],
    ],
];
