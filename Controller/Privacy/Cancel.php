<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Privacy;

use Hryvinskyi\GdprApi\Api\CustomerRequestManagementInterface;
use Hryvinskyi\GdprFrontend\Model\Notices\PrivacyNotices;
use Hryvinskyi\GdprFrontend\Model\Privacy\RequestOutcome;
use Hryvinskyi\GdprFrontend\Model\Privacy\SignedInCustomer;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Cancel one of the signed-in customer's requests while it waits for its run
 *
 * The service cancels only a request of the session's customer; a visitor without a session is sent to the login
 * page and nothing runs.
 */
class Cancel implements HttpPostActionInterface
{
    /**
     * @param RequestInterface $httpRequest
     * @param CustomerRequestManagementInterface $customerRequests
     * @param SignedInCustomer $customer
     * @param RequestOutcome $outcome
     * @param PrivacyNotices $notices
     */
    public function __construct(
        private readonly RequestInterface $httpRequest,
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
        $requestId = $this->httpRequest->getParam('request_id');
        $requestId = is_string($requestId) ? $requestId : '';

        return $this->outcome->redirectAfter(
            function () use ($customerId, $requestId): ?string {
                $this->customerRequests->cancel($customerId, $requestId);

                return null;
            },
            $this->notices->cancelled()
        );
    }
}
