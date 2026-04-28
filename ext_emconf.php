<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Rate Limiting',
    'description' => 'Frontend request rate limiting middleware for TYPO3',
    'category' => 'fe',
    'author' => 'Benni Mack',
    'author_email' => 'typo3@b13.com',
    'author_company' => 'b13',
    'state' => 'stable',
    'version' => '0.2.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.4.0 - 14.99.0',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
