<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\RequestInterface;
use Hryvinskyi\GdprApi\Api\Data\RequestStatus;
use Hryvinskyi\GdprApi\Api\GuestRequestManagementInterface;
use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\Phrase;

/**
 * The confirm link of a guest's confirmation e-mail: it schedules the request, and is offered only while the request
 * still waits for its confirmation
 */
class ConfirmLink implements GuestLinkActionInterface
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
        return 'gdpr/guest/confirm';
    }

    /**
     * @inheritDoc
     */
    public function pageTitle(): Phrase
    {
        return $this->notices->confirmTitle();
    }

    /**
     * @inheritDoc
     */
    public function pageHandle(): string
    {
        return 'gdpr_guest_confirm_form';
    }

    /**
     * @inheritDoc
     */
    public function doneTitle(): Phrase
    {
        return $this->notices->confirmedTitle();
    }

    /**
     * @inheritDoc
     */
    public function doneHandle(): string
    {
        return 'gdpr_guest_confirm_done';
    }

    /**
     * @inheritDoc
     */
    public function isOfferedFor(RequestInterface $request): bool
    {
        return RequestStatus::tryFrom($request->getStatus())?->isConfirmableBySubject() === true;
    }

    /**
     * @inheritDoc
     */
    public function perform(string $requestId, string $token): RequestInterface
    {
        return $this->guestRequests->confirm($requestId, $token);
    }
}
