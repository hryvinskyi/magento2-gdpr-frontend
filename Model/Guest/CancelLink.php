<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\RequestInterface;
use Hryvinskyi\GdprApi\Api\GuestRequestManagementInterface;
use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\Phrase;

/**
 * The cancel link of a guest's e-mails: it cancels the request while it waits for confirmation or for its run
 */
class CancelLink implements GuestLinkActionInterface
{
    /**
     * @param GuestRequestManagementInterface $guestRequests
     * @param GuestNotices $notices
     */
    public function __construct(
        private readonly GuestRequestManagementInterface $guestRequests,
        private readonly GuestNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function route(): string
    {
        return 'gdpr/guest/cancel';
    }

    /**
     * @inheritDoc
     */
    public function pageTitle(): Phrase
    {
        return $this->notices->cancelTitle();
    }

    /**
     * @inheritDoc
     */
    public function pageHandle(): string
    {
        return 'gdpr_guest_cancel_form';
    }

    /**
     * @inheritDoc
     */
    public function doneTitle(): Phrase
    {
        return $this->notices->cancelledTitle();
    }

    /**
     * @inheritDoc
     */
    public function doneHandle(): string
    {
        return 'gdpr_guest_cancel_done';
    }

    /**
     * @inheritDoc
     */
    public function isOfferedFor(RequestInterface $request): bool
    {
        return $request->isCancellable();
    }

    /**
     * @inheritDoc
     */
    public function perform(string $requestId, string $token): RequestInterface
    {
        return $this->guestRequests->cancel($requestId, $token);
    }
}
