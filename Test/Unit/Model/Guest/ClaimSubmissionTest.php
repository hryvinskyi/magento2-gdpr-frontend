<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Unit\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\GuestClaimInterface;
use Hryvinskyi\GdprApi\Api\GuestRequestManagementInterface;
use Hryvinskyi\GdprFrontend\Model\Guest\ClaimFormData;
use Hryvinskyi\GdprFrontend\Model\Guest\ClaimSubmission;
use Hryvinskyi\GdprFrontend\Model\Guest\GuestResponses;
use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\PageFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

/**
 * A claim the store fails on for a reason it does not tell is answered as every claim that is not refused: with the
 * page that says an e-mail was sent if the details match. Telling the failure would tell that the claim reached
 * the steps only a matching claim takes. The log records the exception's class and code only, since its message can
 * hold the shopper's data.
 */
class ClaimSubmissionTest extends TestCase
{
    /**
     * @return void
     */
    public function testAnUnexpectedFailureLeadsToTheSentPageAndLogsNeitherItsMessageNorItsData(): void
    {
        $guestRequests = $this->createMock(GuestRequestManagementInterface::class);
        $guestRequests->method('submit')->willThrowException(
            new \RuntimeException('Duplicate entry ann@example.com', 1062)
        );
        $paths = [];
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setHeader')->willReturnSelf();
        $redirect->method('setPath')->willReturnCallback(
            static function (string $path) use (&$paths, $redirect): Redirect {
                $paths[] = $path;

                return $redirect;
            }
        );
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);
        $errors = [];
        $messages = $this->createMock(ManagerInterface::class);
        $messages->method('addErrorMessage')->willReturnCallback(
            static function (mixed $message) use (&$errors, $messages): ManagerInterface {
                $errors[] = $message;

                return $messages;
            }
        );
        $logged = [];
        $logger = new class (static function (string $record) use (&$logged): void {
            $logged[] = $record;
        }) extends AbstractLogger {
            /**
             * @param \Closure(string): void $record
             */
            public function __construct(private readonly \Closure $record)
            {
            }

            /**
             * @param mixed $level
             * @param string|\Stringable $message
             * @param array<mixed> $context
             * @return void
             */
            public function log($level, string|\Stringable $message, array $context = []): void
            {
                ($this->record)($message . '|' . json_encode($context));
            }
        };
        $submission = new ClaimSubmission(
            $guestRequests,
            $this->createMock(ClaimFormData::class),
            $messages,
            new GuestResponses(
                $this->createMock(PageFactory::class),
                $redirects,
                new GuestNotices()
            ),
            $logger
        );

        $answer = $submission->submit($this->createMock(GuestClaimInterface::class), 'export');

        self::assertSame($redirect, $answer);
        self::assertSame(['gdpr/guest/sent'], $paths);
        self::assertSame([], $errors);
        self::assertCount(1, $logged);
        self::assertStringContainsString(\RuntimeException::class, $logged[0]);
        self::assertStringContainsString('1062', $logged[0]);
        self::assertStringNotContainsString('ann@example.com', $logged[0]);
        self::assertStringNotContainsString('Duplicate entry', $logged[0]);
    }
}
