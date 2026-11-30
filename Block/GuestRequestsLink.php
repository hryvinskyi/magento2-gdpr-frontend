<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Block;

use Hryvinskyi\GdprFrontend\Model\Config\PrivacyFeatures;
use Magento\Framework\App\DefaultPathInterface;
use Magento\Framework\View\Element\Html\Link\Current;
use Magento\Framework\View\Element\Template\Context;

/**
 * The link to the guest request form, shown only while the store view offers the form
 *
 * The form needs both the privacy features and the guests' requests on; a link to a page that does not exist is
 * shown nowhere.
 */
class GuestRequestsLink extends Current
{
    /**
     * @param Context $context
     * @param DefaultPathInterface $defaultPath
     * @param PrivacyFeatures $features
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        DefaultPathInterface $defaultPath,
        private readonly PrivacyFeatures $features,
        array $data = []
    ) {
        parent::__construct($context, $defaultPath, $data);
    }

    /**
     * Render the link while the store view offers the guest form, and nothing otherwise
     *
     * @return string
     */
    protected function _toHtml()
    {
        if (!$this->features->isGuestFlowEnabled((int)$this->_storeManager->getStore()->getId())) {
            return '';
        }

        return parent::_toHtml();
    }
}
