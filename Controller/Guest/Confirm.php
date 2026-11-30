<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Guest;

use Hryvinskyi\GdprFrontend\Model\Guest\ConfirmLink;
use Hryvinskyi\GdprFrontend\Model\Guest\GuestLinkFlow;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * The confirm link of a guest's confirmation e-mail, its page and its post
 *
 * It answers in every store view: the link must work even after the store turned the guest form off.
 */
class Confirm implements HttpGetActionInterface, HttpPostActionInterface
{
    /**
     * @param GuestLinkFlow $flow
     * @param ConfirmLink $link
     */
    public function __construct(
        private readonly GuestLinkFlow $flow,
        private readonly ConfirmLink $link
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        return $this->flow->answer($this->link);
    }
}
