<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Unit\ViewModel;

use Hryvinskyi\GdprApi\Api\CustomerRequestManagementInterface;
use Hryvinskyi\GdprApi\Api\Data\RequestInterface;
use Hryvinskyi\GdprApi\Api\Data\RequestStatus;
use Hryvinskyi\GdprApi\Api\RequestTimingsInterface;
use Hryvinskyi\GdprFrontend\Model\Format\StoreMoments;
use Hryvinskyi\GdprFrontend\ViewModel\PrivacySettings;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The privacy page offers a new request of a kind only while the signed-in customer has no open request of that
 * kind: one export, and one destructive request whichever of erase and anonymise it is. A request is open until it
 * completes, is cancelled or expires; a failed one stays open.
 *
 * In place of the form, the page tells where the open request stands: an export is being prepared until its run
 * fails; a destructive request can be cancelled while it waits, is only named while it runs, and is told as not
 * completed once its run failed, the store having been told.
 */
class PrivacySettingsTest extends TestCase
{
    /**
     * @param list<array{string, string}> $held Type and status of each request the customer has
     * @param bool $exportOffered
     * @param bool $destructiveOffered
     * @return void
     */
    #[DataProvider('requestsHeld')]
    public function testANewRequestIsOfferedOnlyWhileTheCustomerHasNoOpenRequestOfItsKind(
        array $held,
        bool $exportOffered,
        bool $destructiveOffered
    ): void {
        $settings = $this->settings(...array_map(
            fn (array $request): RequestInterface => $this->createConfiguredStub(
                RequestInterface::class,
                ['getType' => $request[0], 'getStatus' => $request[1]]
            ),
            $held
        ));

        self::assertSame(
            ['export' => $exportOffered, 'destructive' => $destructiveOffered],
            ['export' => $settings->isExportAllowed(), 'destructive' => $settings->isDestructiveAllowed()]
        );
    }

    /**
     * @return array<string, array{list<array{string, string}>, bool, bool}>
     */
    public static function requestsHeld(): array
    {
        return [
            'no request at all' => [[], true, true],
            'a scheduled export holds only the export' => [[['export', 'scheduled']], false, true],
            'a failed anonymise holds the destructive request' => [[['anonymise', 'failed']], true, false],
            'a pending erase holds the destructive request' => [[['erase', 'pending_confirmation']], true, false],
            'final requests hold nothing' => [
                [['erase', 'completed'], ['export', 'cancelled'], ['anonymise', 'expired']],
                true,
                true,
            ],
        ];
    }

    /**
     * @param string $type
     * @param string $status
     * @param string $notice
     * @return void
     */
    #[DataProvider('openRequests')]
    public function testThePageTellsWhereTheOpenRequestOfAKindStands(string $type, string $status, string $notice): void
    {
        $settings = $this->settings($this->createConfiguredStub(RequestInterface::class, [
            'getType' => $type,
            'getStatus' => $status,
            'isCancellable' => RequestStatus::from($status)->isCancellableBySubject(),
        ]));

        self::assertSame(
            $notice,
            $type === 'export' ? $settings->getExportNotice() : $settings->getDestructiveNotice()
        );
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function openRequests(): array
    {
        $prepared = 'A copy of your data is being prepared. You can request a new one when it is done.';
        $held = 'You already have a request to delete or anonymise your account.';

        return [
            'an export waiting for confirmation' => ['export', 'pending_confirmation', $prepared],
            'a scheduled export' => ['export', 'scheduled', $prepared],
            'a running export' => ['export', 'running', $prepared],
            'a failed export' => [
                'export',
                'failed',
                'We could not complete your request for a copy of your data. The store has been told.',
            ],
            'an erase waiting for confirmation' => [
                'erase',
                'pending_confirmation',
                $held . ' You can cancel it while it waits.',
            ],
            'a scheduled anonymise' => ['anonymise', 'scheduled', $held . ' You can cancel it while it waits.'],
            'a running erase' => ['erase', 'running', $held],
            'a failed anonymise' => [
                'anonymise',
                'failed',
                $held . ' It could not be completed. The store has been told.',
            ],
        ];
    }

    /**
     * The page's view model for customer 7, whose requests are the given ones
     *
     * @param RequestInterface ...$requests
     * @return PrivacySettings
     */
    private function settings(RequestInterface ...$requests): PrivacySettings
    {
        $service = $this->createMock(CustomerRequestManagementInterface::class);
        $service->method('getList')->with(7)->willReturn(array_values($requests));
        $session = $this->createMock(Session::class);
        $session->method('getCustomerId')->willReturn('7');

        return new PrivacySettings(
            $service,
            $session,
            new StoreMoments(
                $this->createStub(TimezoneInterface::class),
                $this->createStub(StoreManagerInterface::class)
            ),
            $this->createStub(RequestTimingsInterface::class),
            $this->createStub(CustomerRepositoryInterface::class)
        );
    }
}
