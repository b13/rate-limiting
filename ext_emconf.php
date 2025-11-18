<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Rate Limiting',
    'description' => 'Frontend request rate limiting middleware for TYPO3',
    'category' => 'fe',
    'author' => 'Benni Mack',
    'author_email' => 'benni@b13.com',
    'author_company' => 'b13',
    'state' => 'stable',
    'version' => '0.1.0',
    'constraints' => [
        'depends' => [
            'typo3' => '13.40 - 14.0.0',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
