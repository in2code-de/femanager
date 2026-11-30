<?php

declare(strict_types=1);

namespace In2code\Femanager\Domain\Repository;

use DateTimeImmutable;
use Exception;
use In2code\Femanager\Domain\Model\Log;
use In2code\Femanager\Domain\Model\User;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

class LogRepository extends Repository
{
    protected $defaultOrderings = array(
        'tstamp' => QueryInterface::ORDER_DESCENDING
    );

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly Context $context,
        private readonly ConfigurationManagerInterface $configurationManager,
    ) {
        parent::__construct();
    }

    // Bypasses Extbase persistence, which would also persist a new or modified related user
    public function insertEntry(Log $log, ?User $user): void
    {
        $timestamp = (int)$this->context->getPropertyFromAspect('date', 'timestamp');
        $this->connectionPool->getConnectionForTable(Log::TABLE_NAME)->insert(
            Log::TABLE_NAME,
            [
                'pid' => $user?->getPid() ?? $this->getStoragePidForNewEntries(),
                'user' => (int)$user?->getUid(),
                'title' => $log->getTitle(),
                'state' => $log->getState(),
                'additional_properties' => $log->getAdditionalProperties(),
                'tstamp' => $timestamp,
                'crdate' => $timestamp,
            ],
            [
                'pid' => Connection::PARAM_INT,
                'user' => Connection::PARAM_INT,
                'title' => Connection::PARAM_STR,
                'state' => Connection::PARAM_INT,
                'additional_properties' => Connection::PARAM_STR,
                'tstamp' => Connection::PARAM_INT,
                'crdate' => Connection::PARAM_INT,
            ]
        );
    }

    // Same fallback as Extbase uses for new records without a pid
    private function getStoragePidForNewEntries(): int
    {
        $frameworkConfiguration = [];
        try {
            $frameworkConfiguration = $this->configurationManager->getConfiguration(
                ConfigurationManagerInterface::CONFIGURATION_TYPE_FRAMEWORK
            );
        } catch (NoServerRequestGivenException) {
            // without a request, Extbase falls back to pid 0 as well
        }

        $persistence = $frameworkConfiguration['persistence'] ?? [];
        $storagePids = GeneralUtility::intExplode(',', (string)($persistence['storagePid'] ?? '0'));
        $classStoragePid = (int)($persistence['classes'][Log::class]['newRecordStoragePid'] ?? 0);
        return $classStoragePid ?: $storagePids[0];
    }

    public function findByFilter(array $filter): iterable
    {
        $constraints = [];
        $query = $this->createQuery();

        $query->getQuerySettings()->setRespectStoragePage(false);
        $query->getQuerySettings()->setIgnoreEnableFields(true);
        $query->getQuerySettings()->setRespectSysLanguage(false);

        if (!empty($filter['user'] ?? '')) {
            $constraints['user'] = $query->equals('user', $filter['user']);
        }

        if (!empty($filter['state'] ?? '')) {
            $constraints['state'] = $query->equals('state', $filter['state']);
        }

        if (!empty($filter['fromDate'] ?? '')) {
            try {
                $constraints['from'] = $query->greaterThanOrEqual('tstamp', new DateTimeImmutable($filter['fromDate']));
            } catch (Exception $e) {
                // ignore filter
            }
        }

        if (!empty($filter['untilDate'] ?? '')) {
            try {
                $constraints['until'] = $query->lessThan('tstamp', new DateTimeImmutable($filter['untilDate']));
            } catch (Exception $e) {
                // ignore filter
            }

        }

        $query->matching($query->logicalAnd(...$constraints));

        return $query->execute();
    }
}
