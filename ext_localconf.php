<?php

declare(strict_types=1);

(static function (): void {
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['scheduler']['tasks'][\TYPO3\CMS\Scheduler\Task\TableGarbageCollectionTask::class]['options']['tables']['tx_rate_limiting_log'] = [
        'dateField' => 'timestamp',
        'expirePeriod' => '90',
    ];
})();
