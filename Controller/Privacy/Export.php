<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Privacy;

use Hryvinskyi\GdprApi\Api\CustomerRequestManagementInterface;
use Hryvinskyi\GdprApi\Api\Data\RequestType;
use Hryvinskyi\GdprFrontend\Model\Notices\PrivacyNotices;
use Hryvinskyi\GdprFrontend\Model\Privacy\RequestOutcome;
use Hryvinskyi\GdprFrontend\Model\Privacy\SignedInCustomer;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Request a copy of the signed-in customer's data
 *
 * The customer is the session's; a visitor without one is sent to the login page and nothing runs.
 */
class Export implements HttpPostActionInterface
{
    /**
     * @param CustomerRequestManagementInterface $customerRequests
     * @param SignedInCustomer $customer
     * @param RequestOutcome $outcome
     * @param PrivacyNotices $notices
     */
    public function __construct(
        private readonly CustomerRequestManagementInterface $customerRequests,
        private readonly SignedInCustomer $customer,
        private readonly RequestOutcome $outcome,
        private readonly PrivacyNotices $notices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $login = $this->customer->loginRedirect();
        if ($login !== null) {
            return $login;
        }
        $customerId = $this->customer->id();

        return $this->outcome->redirectAfter(
            function () use ($customerId): ?string {
                $this->customerRequests->create($customerId, RequestType::Export->value);

                return null;
            },
            $this->notices->exportRequested()
        );
    }
}
