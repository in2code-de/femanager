<?php

namespace In2code\Femanager\Tests\Unit\Utility;

use In2code\Femanager\Domain\Model\User;
use In2code\Femanager\Utility\HashUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Class HashUtilityTest
 * @coversDefaultClass \In2code\Femanager\Utility\HashUtility
 */
class HashUtilityTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    protected array $testFilesToDelete = [];

    protected User $user;

    public function setUp(): void
    {
        parent::setUp();
        $this->user = new User();
        $this->user->setUsername('foo');
    }

    /**
     * @covers \In2code\Femanager\Utility\AbstractUtility::getEncryptionKey
     */
    public function testEncryptionKey(): void
    {
        $this->expectExceptionCode(1516373945265);
        HashUtility::createHashForUser($this->user);
    }

    /**
     * @SuppressWarnings(PHPMD.Superglobals)
     * @covers ::validHash
     */
    public function testValidHash(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'abc';
        self::assertTrue(HashUtility::validHash('715e5634c193bbe4', $this->user));
    }

    /**
     * @SuppressWarnings(PHPMD.Superglobals)
     * @covers ::createHashForUser
     * @covers ::hashString
     * @covers \In2code\Femanager\Utility\AbstractUtility::getEncryptionKey
     */
    public function testCreateHashForUser(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'abc';
        $hash = HashUtility::createHashForUser($this->user);
        self::assertSame('715e5634c193bbe4', $hash);
    }

    /**
     * @SuppressWarnings(PHPMD.Superglobals)
     * @covers ::createHashForUser
     * @covers ::createScopedHash
     */
    public function testScopedHashDiffersFromUserHashOfSuffixedUsername(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'abc';
        $this->user->_setProperty('uid', 1);

        foreach (['admin', 'show'] as $scope) {
            $suffixedUser = new User();
            $suffixedUser->setUsername('foo' . $scope);
            $suffixedUser->_setProperty('uid', 2);

            self::assertFalse(
                HashUtility::validHash(HashUtility::createHashForUser($suffixedUser), $this->user, $scope)
            );
        }
    }

    /**
     * @SuppressWarnings(PHPMD.Superglobals)
     * @covers ::validHash
     * @covers ::createScopedHash
     */
    public function testScopedHashIsOnlyValidForItsScopeAndUser(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'abc';
        $this->user->_setProperty('uid', 1);
        $adminHash = HashUtility::createHashForUser($this->user, 'admin');

        $namesake = new User();
        $namesake->setUsername('foo');
        $namesake->_setProperty('uid', 2);

        self::assertTrue(HashUtility::validHash($adminHash, $this->user, 'admin'));
        self::assertFalse(HashUtility::validHash($adminHash, $this->user, 'show'));
        self::assertFalse(HashUtility::validHash($adminHash, $this->user));
        self::assertFalse(HashUtility::validHash($adminHash, $namesake, 'admin'));
    }
}
