<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Guest;

use Hryvinskyi\GdprFrontend\Model\Config\PrivacyFeatures;
use Hryvinskyi\GdprFrontend\Model\Guest\GuestResponses;
use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\Page;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The form a shopper without an account sends a privacy request from
 *
 * A store view without the privacy features or without the guests' requests has no such page.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param PrivacyFeatures $features
     * @param StoreManagerInterface $stores
     * @param GuestResponses $responses
     * @param GuestNotices $notices
     */
    public function __construct(
        private readonly PrivacyFeatures $features,
        private readonly StoreManagerInterface $stores,
        private readonly GuestResponses $responses,
        private readonly GuestNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): Page
    {
        if (!$this->features->isGuestFlowEnabled((int)$this->stores->getStore()->getId())) {
            return $this->responses->notFound();
        }

        return $this->responses->page($this->notices->formTitle());
    }
}
