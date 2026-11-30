<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\ViewModel;

use Hryvinskyi\GdprFrontend\Model\Guest\ClaimFormData;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the guest request form shows in its fields: the order number and the e-mail address of the claim the store
 * just refused, once, and nothing otherwise
 *
 * The page is never cached, so what it shows is the visitor's own.
 */
class GuestRequestForm implements ArgumentInterface
{
    /**
     * The kept fields, once taken
     *
     * @var array{order_number: string, email: string}|null
     */
    private ?array $kept = null;

    /**
     * @param ClaimFormData $formData
     */
    public function __construct(private readonly ClaimFormData $formData)
    {
    }

    /**
     * Get the order number to show in its field
     *
     * @return string
     */
    public function getOrderNumber(): string
    {
        return $this->kept()['order_number'];
    }

    /**
     * Get the e-mail address to show in its field
     *
     * @return string
     */
    public function getEmail(): string
    {
        return $this->kept()['email'];
    }

    /**
     * The fields kept for the form, taken once
     *
     * @return array{order_number: string, email: string}
     */
    private function kept(): array
    {
        return $this->kept ??= $this->formData->take();
    }
}
