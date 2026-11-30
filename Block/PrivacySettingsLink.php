<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Block;

use Hryvinskyi\GdprApi\Api\CustomerPrivacyAvailabilityInterface;
use Hryvinskyi\GdprFrontend\Model\Privacy\SignedInCustomer;
use Magento\Customer\Block\Account\SortLink;
use Magento\Framework\App\DefaultPathInterface;
use Magento\Framework\View\Element\Template\Context;

/**
 * The account navigation's link to Privacy Settings, shown only to a customer the page is offered to
 *
 * The page is offered by the store view the customer's account belongs to, whichever store view the customer
 * browses, so the link follows that store view too: a link to a page the customer cannot open is shown nowhere.
 */
class PrivacySettingsLink extends SortLink
{
    /**
     * @param Context $context
     * @param DefaultPathInterface $defaultPath
     * @param SignedInCustomer $customer
     * @param CustomerPrivacyAvailabilityInterface $availability
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        DefaultPathInterface $defaultPath,
        private readonly SignedInCustomer $customer,
        private readonly CustomerPrivacyAvailabilityInterface $availability,
        array $data = []
    ) {
        parent::__construct($context, $defaultPath, $data);
    }

    /**
     * Render the link while the signed-in customer is offered Privacy Settings, and nothing otherwise
     *
     * @return string
     */
    protected function _toHtml()
    {
        if (!$this->availability->isAvailable($this->customer->id())) {
            return '';
        }

        return parent::_toHtml();
    }
}
