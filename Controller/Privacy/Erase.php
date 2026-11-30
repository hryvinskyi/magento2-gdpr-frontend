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
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Request that the signed-in customer's account be erased or anonymised
 *
 * - The form names the type: erase or anonymise; any other is refused.
 * - The customer confirms that they understand the consequences; without it nothing is checked or requested.
 * - The account's password goes to the service, which checks it as a sign-in does.
 * - The customer is the session's; a visitor without one is sent to the login page and nothing runs.
 */
class Erase implements HttpPostActionInterface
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
        $type = RequestType::tryFrom($this->field('type'));
        if ($type === null || !$type->isDestructive()) {
            return $this->outcome->refuse($this->notices->unexpectedError());
        }
        if ($this->field('confirm_consequences') === '') {
            return $this->outcome->refuse($this->notices->consequencesNotConfirmed());
        }
        $customerId = $this->customer->id();
        $password = $this->field('password');

        return $this->outcome->redirectAfter(
            function () use ($customerId, $type, $password): ?string {
                $this->customerRequests->create($customerId, $type->value, $password);

                return null;
            },
            $this->notices->destructiveRequested()
        );
    }

    /**
     * A posted field as text, empty when it is missing or not text
     *
     * @param string $name
     * @return string
     */
    private function field(string $name): string
    {
        $value = $this->httpRequest->getParam($name);

        return is_string($value) ? $value : '';
    }
}
