<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Privacy;

use Hryvinskyi\GdprApi\Api\CustomerPrivacyAvailabilityInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\ForwardFactory;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Whether the visitor may open a Privacy Settings page that does not ask a request service first
 *
 * - A visitor without a customer session is sent to the login page.
 * - A customer whose account belongs to a store view with the privacy features off has no such page, whichever store
 *   view the customer browses: the store view of the account is the one that accepts or refuses the customer's
 *   requests, so the page never offers what would be refused, nor hides what would be accepted.
 */
class PrivacyAccess
{
    /**
     * @param SignedInCustomer $customer
     * @param CustomerPrivacyAvailabilityInterface $availability
     * @param ForwardFactory $forwards
     */
    public function __construct(
        private readonly SignedInCustomer $customer,
        private readonly CustomerPrivacyAvailabilityInterface $availability,
        private readonly ForwardFactory $forwards
    ) {
    }

    /**
     * Get the answer that replaces the page, when the visitor may not open it
     *
     * @return Redirect|Forward|null The way to the login page, the page-not-found answer, or null when the signed-in
     *     customer may open the page
     */
    public function refusal(): Redirect|Forward|null
    {
        $login = $this->customer->loginRedirect();
        if ($login !== null) {
            return $login;
        }
        if (!$this->availability->isAvailable($this->customer->id())) {
            return $this->forwards->create()->forward('noroute');
        }

        return null;
    }
}
