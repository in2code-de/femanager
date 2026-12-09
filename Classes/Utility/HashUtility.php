<?php

declare(strict_types=1);

namespace In2code\Femanager\Utility;

use In2code\Femanager\Domain\Model\User;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Class HashUtility
 */
class HashUtility extends AbstractUtility
{
    private const HMAC_ADDITIONAL_SECRET = 'femanager/scoped-confirmation';

    /**
     * Check if given hash is correct
     * suffix is used for admin or user confirmation. In case of an admin confirmation "admin" is used
     */
    public static function validHash(string $hash, User $user, string $suffix = ''): bool
    {
        return hash_equals(self::createHashForUser($user, $suffix), $hash);
    }

    /**
     * Create hash for a user
     *  suffix is used for admin or user confirmation. In case of an admin confirmation "admin" is used
     */
    public static function createHashForUser(User $user, string $suffix = ''): string
    {
        return $suffix === '' ? self::hashString($user->getUsername()) : self::createScopedHash($user, $suffix);
    }

    /**
     * Create Hash from String and TYPO3 Encryption Key (if available)
     *
     * @param string $string Any String to hash
     * @param int $length Hash Length
     * @return string Hashed String
     */
    protected static function hashString(string $string, int $length = 16): string
    {
        return substr(md5($string . self::getEncryptionKey()), 0, $length);
    }

    protected static function createScopedHash(User $user, string $scope): string
    {
        // throws if no encryption key is configured, the core hmac would accept an empty key
        self::getEncryptionKey();

        return GeneralUtility::hmac(
            implode('/', [$scope, (int)$user->getUid(), $user->getUsername()]),
            self::HMAC_ADDITIONAL_SECRET
        );
    }
}
