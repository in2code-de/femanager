<?php

declare(strict_types=1);

namespace In2code\Femanager\Utility;

use In2code\Femanager\Domain\Model\Log;
use In2code\Femanager\Domain\Model\User;
use In2code\Femanager\Domain\Repository\LogRepository;
use In2code\Femanager\Event\UserLogEvent;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Class LogUtility
 */
class LogUtility
{
    public function __construct(
        private readonly LogRepository $logRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
    }

    /**
     * @param int $state State to log
     * @param ?User $user Related User
     * @param array $additionalProperties for individual logging
     * @codeCoverageIgnore
     */
    public function log($state, ?User $user = null, array $additionalProperties = []): void
    {
        if (!ConfigurationUtility::isDisableLogActive()) {
            $log = GeneralUtility::makeInstance(Log::class);
            $log->setTitle(LocalizationUtility::translateByState($state));
            $log->setState($state);

            if (!empty($additionalProperties)) {
                try {
                    $properties = json_encode(
                        $additionalProperties,
                        JSON_THROW_ON_ERROR |
                        JSON_INVALID_UTF8_SUBSTITUTE |
                        JSON_PARTIAL_OUTPUT_ON_ERROR
                    );
                } catch (\JsonException $exception) {
                    $properties = json_encode(['error' => 'Data not encodable']);
                }

                $log->setAdditionalProperties($properties);
            }
            $this->logRepository->insertEntry($log, $user);
        }

        $this->eventDispatcher->dispatch(new UserLogEvent($user, $state, $additionalProperties));
    }
}
