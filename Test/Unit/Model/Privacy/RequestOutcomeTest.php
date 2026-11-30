<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Unit\Model\Privacy;

use Hryvinskyi\GdprApi\Api\Exception\OpenRequestExistsException;
use Hryvinskyi\GdprFrontend\Model\Notices\PrivacyNotices;
use Hryvinskyi\GdprFrontend\Model\Privacy\RequestOutcome;
use Hryvinskyi\GdprFrontend\Model\Privacy\SignedInCustomer;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

/**
 * What the shopper is told after a privacy action fails:
 * - a refusal that carries its own reason, such as an open request of the same kind, shows that reason;
 * - any other failure shows one generic sentence, and the log records only the exception's class and code: its
 *   message can hold the shopper's data, so it is neither shown nor logged.
 */
class RequestOutcomeTest extends TestCase
{
    /**
     * Error messages shown to the shopper
     *
     * @var list<string>
     */
    private array $errors = [];

    /**
     * Log records, each its level, message and context flattened to text
     *
     * @var list<string>
     */
    private array $logged = [];

    /**
     * @return void
     */
    public function testARefusalWithAReasonOfItsOwnShowsThatReason(): void
    {
        $this->outcome()->redirectAfter(
            static fn (): never => throw new OpenRequestExistsException(
                new Phrase('You already have an open request of this kind.')
            ),
            new Phrase('Done.')
        );

        self::assertSame(['You already have an open request of this kind.'], $this->errors);
    }

    /**
     * @return void
     */
    public function testAnUnexpectedFailureShowsTheGenericSentenceAndLogsNeitherItsMessageNorItsData(): void
    {
        $this->outcome()->redirectAfter(
            static fn (): never => throw new \RuntimeException('Duplicate entry jane.doe@example.com', 1062),
            new Phrase('Done.')
        );

        self::assertSame([(string)(new PrivacyNotices())->unexpectedError()], $this->errors);
        self::assertCount(1, $this->logged);
        self::assertStringContainsString(\RuntimeException::class, $this->logged[0]);
        self::assertStringContainsString('1062', $this->logged[0]);
        self::assertStringNotContainsString('jane.doe@example.com', $this->logged[0]);
        self::assertStringNotContainsString('Duplicate entry', $this->logged[0]);
    }

    /**
     * The outcome over a message manager and a logger that record what they receive
     *
     * @return RequestOutcome
     */
    private function outcome(): RequestOutcome
    {
        $messages = $this->createMock(ManagerInterface::class);
        $messages->method('addErrorMessage')->willReturnCallback(
            function (mixed $message) use ($messages): ManagerInterface {
                $this->errors[] = is_scalar($message) || $message instanceof \Stringable ? (string)$message : '';

                return $messages;
            }
        );
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $redirect->method('setUrl')->willReturnSelf();
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);

        $logger = new class (function (string $record): void {
            $this->logged[] = $record;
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
                ($this->record)(
                    (is_scalar($level) ? (string)$level : '') . '|' . $message . '|' . json_encode($context)
                );
            }
        };

        return new RequestOutcome(
            $messages,
            $redirects,
            $logger,
            new PrivacyNotices(),
            $this->createStub(SignedInCustomer::class)
        );
    }
}
