<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\ViewModel;

use Hryvinskyi\GdprApi\Api\Data\RequestType;
use Hryvinskyi\GdprFrontend\Model\Format\StoreMoments;
use Hryvinskyi\GdprFrontend\Model\Guest\LinkedRequest;
use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What a confirm or cancel page tells of its request: what kind it is, when it was made, and, once confirmed, from
 * when it runs, each moment in the store's timezone and locale
 *
 * A guest may hold an export and an erase at once, so the page names the one its link acts on.
 */
class GuestLinkedRequest implements ArgumentInterface
{
    /**
     * @param LinkedRequest $linked
     * @param StoreMoments $moments
     * @param GuestNotices $notices
     */
    public function __construct(
        private readonly LinkedRequest $linked,
        private readonly StoreMoments $moments,
        private readonly GuestNotices $notices
    ) {
    }

    /**
     * Get the kind of request in words
     *
     * @return string|null Null when the page is about no request
     */
    public function getTypeLabel(): ?string
    {
        $type = RequestType::tryFrom((string)$this->linked->request()?->getType());

        return $type === null ? null : (string)$this->notices->typeLabel($type);
    }

    /**
     * Get the moment the request was made
     *
     * @return string|null Null when the page is about no request
     */
    public function getRequestedAt(): ?string
    {
        $requestedAt = $this->linked->request()?->getRequestedAt();

        return $requestedAt === null ? null : $this->moments->moment($requestedAt);
    }

    /**
     * Get the moment the request runs from
     *
     * @return string|null Null when the page is about no request or it has no execution time
     */
    public function getRunsAfter(): ?string
    {
        $runsAfter = $this->linked->request()?->getExecuteAfter();

        return $runsAfter === null ? null : $this->moments->moment($runsAfter);
    }
}
