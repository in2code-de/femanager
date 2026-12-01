<?php

declare(strict_types=1);

namespace In2code\Femanager\Tests\Unit\Controller;

use In2code\Femanager\Controller\EditController;
use In2code\Femanager\Domain\Model\User;
use In2code\Femanager\Domain\Model\UserGroup;
use Nimut\TestingFramework\TestCase\UnitTestCase;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * @coversDefaultClass \In2code\Femanager\Controller\EditController
 */
class EditControllerTest extends UnitTestCase
{
    private TestableEditController $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = $this->getMockBuilder(TestableEditController::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();
    }

    /** @covers ::discardSubmittedValues */
    public function testSubmittedValuesOfPersistedUserAreDiscarded(): void
    {
        $storedUsergroups = new ObjectStorage();
        $storedUsergroups->attach(new UserGroup());
        $storedUsergroups->_memorizeCleanState();
        $user = new User();
        $user->setFirstName('Stored');
        $user->setPassword('$argon2i$stored');
        $user->setUsergroup($storedUsergroups);
        $user->_memorizeCleanState();

        $submittedUsergroups = new ObjectStorage();
        $submittedUsergroups->attach(new UserGroup());
        $submittedUsergroups->attach(new UserGroup());
        $user->setFirstName('Submitted');
        $user->setPassword('plaintext');
        $user->setUsergroup($submittedUsergroups);

        $this->subject->discard($user);

        self::assertSame('Stored', $user->getFirstName());
        self::assertSame('$argon2i$stored', $user->getPassword());
        self::assertCount(1, $user->getUsergroup());
        self::assertFalse($user->_isDirty());
    }

    /** @covers ::discardSubmittedValues */
    public function testNewUserWithoutCleanStateIsLeftUnchanged(): void
    {
        $user = new User();
        $user->setFirstName('Submitted');

        $this->subject->discard($user);

        self::assertSame('Submitted', $user->getFirstName());
    }
}

class TestableEditController extends EditController
{
    public function discard(User $user): void
    {
        $this->discardSubmittedValues($user);
    }
}
