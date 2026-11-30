<?php

declare(strict_types=1);

namespace In2code\Femanager\Tests\Unit\Domain\Repository;

use DateTimeImmutable;
use In2code\Femanager\Domain\Model\Log;
use In2code\Femanager\Domain\Model\User;
use In2code\Femanager\Domain\Repository\LogRepository;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

#[CoversClass(LogRepository::class)]
class LogRepositoryTest extends UnitTestCase
{
    private const TIMESTAMP = 1764500000;
    private const ADDITIONAL_PROPERTIES = '{"allowedUsergroups":[]}';

    protected Connection&MockObject $connection;
    protected ConfigurationManagerInterface&MockObject $configurationManager;
    protected LogRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = $this->createMock(Connection::class);
        $connectionPool = $this->createMock(ConnectionPool::class);
        $connectionPool->method('getConnectionForTable')->willReturn($this->connection);
        $this->configurationManager = $this->createMock(ConfigurationManagerInterface::class);
        $context = new Context();
        $context->setAspect('date', new DateTimeAspect(new DateTimeImmutable('@' . self::TIMESTAMP)));
        $this->repository = new LogRepository($connectionPool, $context, $this->configurationManager);
    }

    #[Test]
    public function insertEntryWritesUserUidAndPidWithBoundTypes(): void
    {
        $user = new User();
        $user->_setProperty('uid', 42);
        $user->setPid(5);
        $this->configurationManager->expects(self::never())->method('getConfiguration');
        $this->connection->expects(self::once())->method('insert')->with(
            Log::TABLE_NAME,
            $this->expectedRow(5, 42),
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

        $this->repository->insertEntry($this->createLog(), $user);
    }

    public static function storagePidDataProvider(): array
    {
        return [
            'first storagePid' => [['persistence' => ['storagePid' => '7,8']], 7],
            'newRecordStoragePid of the log class' => [
                ['persistence' => ['storagePid' => '7', 'classes' => [Log::class => ['newRecordStoragePid' => '9']]]],
                9,
            ],
            'no persistence configuration' => [[], 0],
        ];
    }

    #[Test]
    #[DataProvider('storagePidDataProvider')]
    public function insertEntryUsesConfiguredStoragePidForUsersWithoutPid(
        array $frameworkConfiguration,
        int $expectedPid
    ): void {
        $this->configurationManager->method('getConfiguration')->willReturn($frameworkConfiguration);
        $this->connection->expects(self::once())->method('insert')
            ->with(Log::TABLE_NAME, $this->expectedRow($expectedPid, 0), self::anything());

        $this->repository->insertEntry($this->createLog(), new User());
    }

    #[Test]
    public function insertEntryFallsBackToRootPageWithoutRequest(): void
    {
        $this->configurationManager->method('getConfiguration')
            ->willThrowException(new NoServerRequestGivenException('', 1));
        $this->connection->expects(self::once())->method('insert')
            ->with(Log::TABLE_NAME, $this->expectedRow(0, 0), self::anything());

        $this->repository->insertEntry($this->createLog(), null);
    }

    private function createLog(): Log
    {
        $log = new Log();
        $log->setTitle('Profile update not authorized');
        $log->setState(Log::STATUS_PROFILEUPDATENOTAUTHORIZED);
        $log->setAdditionalProperties(self::ADDITIONAL_PROPERTIES);
        return $log;
    }

    private function expectedRow(int $pid, int $userUid): array
    {
        return [
            'pid' => $pid,
            'user' => $userUid,
            'title' => 'Profile update not authorized',
            'state' => Log::STATUS_PROFILEUPDATENOTAUTHORIZED,
            'additional_properties' => self::ADDITIONAL_PROPERTIES,
            'tstamp' => self::TIMESTAMP,
            'crdate' => self::TIMESTAMP,
        ];
    }
}
