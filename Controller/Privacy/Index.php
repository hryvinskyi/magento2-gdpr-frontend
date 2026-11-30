<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Privacy;

use Hryvinskyi\GdprFrontend\Model\Notices\PrivacyNotices;
use Hryvinskyi\GdprFrontend\Model\Privacy\PrivacyAccess;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * The signed-in customer's Privacy Settings page
 *
 * A visitor without a customer session is sent to the login page and the page is not built. A customer whose account
 * belongs to a store view with the privacy features off has no such page, whichever store view the customer browses.
 */
class Index implements HttpGetActionInterface
{
    /**
     * @param PrivacyAccess $access
     * @param PageFactory $pages
     * @param PrivacyNotices $notices
     */
    public function __construct(
        private readonly PrivacyAccess $access,
        private readonly PageFactory $pages,
        private readonly PrivacyNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): Page|Forward|Redirect
    {
        $refusal = $this->access->refusal();
        if ($refusal !== null) {
            return $refusal;
        }
        $page = $this->pages->create();
        $page->getConfig()->getTitle()->set((string)$this->notices->pageTitle());

        return $page;
    }
}
