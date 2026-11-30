<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\GuestClaimInterface;
use Hryvinskyi\GdprApi\Api\Data\GuestClaimInterfaceFactory;
use Magento\Framework\App\RequestInterface;

/**
 * The claim and the request type the guest form posts
 *
 * The form has one field for the value that proves the order, and a choice of what that value is: the billing last
 * name or the billing postcode. The claim carries the value as the one chosen, and as neither when the choice is
 * something else, so the store refuses the claim as incomplete. A field that is missing or not text is empty.
 */
class ClaimForm
{
    /**
     * Choice of the billing last name
     */
    private const BY_LASTNAME = 'lastname';

    /**
     * Choice of the billing postcode
     */
    private const BY_POSTCODE = 'postcode';

    /**
     * @param RequestInterface $httpRequest
     * @param GuestClaimInterfaceFactory $claims
     */
    public function __construct(
        private readonly RequestInterface $httpRequest,
        private readonly GuestClaimInterfaceFactory $claims
    ) {
    }

    /**
     * The claim the form posted
     *
     * @return GuestClaimInterface
     */
    public function claim(): GuestClaimInterface
    {
        $verifyBy = $this->field('verify_by');
        $value = $this->field('verify_value');

        return $this->claims->create()
            ->setOrderNumber($this->field('order_number'))
            ->setEmail($this->field('email'))
            ->setLastname($verifyBy === self::BY_LASTNAME ? $value : null)
            ->setPostcode($verifyBy === self::BY_POSTCODE ? $value : null);
    }

    /**
     * The request type the form posted
     *
     * @return string
     */
    public function type(): string
    {
        return $this->field('type');
    }

    /**
     * A posted field as text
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
