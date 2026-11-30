<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Guest;

use Hryvinskyi\GdprFrontend\Model\Guest\GuestResponses;
use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;

/**
 * The page every claim leads to unless the store refuses it: the same words whether or not it matches an order
 */
class Sent implements HttpGetActionInterface
{
    /**
     * @param GuestResponses $responses
     * @param GuestNotices $notices
     */
    public function __construct(
        private readonly GuestResponses $responses,
        private readonly GuestNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): Page
    {
        return $this->responses->page($this->notices->sentTitle());
    }
}
