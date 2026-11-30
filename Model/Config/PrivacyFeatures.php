<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The privacy settings the storefront pages read, each for one store view
 *
 * - The privacy features are on or off per store view; with them off a store has no privacy page to show or link to.
 * - The guest request form is offered per store view only while both the privacy features and the guests' requests
 *   are on.
 */
class PrivacyFeatures
{
    /**
     * Configuration path of the store view's switch of the privacy features
     */
    private const ENABLED = 'hryvinskyi_gdpr/general/enabled';

    /**
     * Configuration path of the store view's switch of the requests of shoppers without an account
     */
    private const GUEST_REQUESTS = 'hryvinskyi_gdpr/requests/guest_enabled';

    /**
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    /**
     * Check whether a store view offers the privacy features
     *
     * @param int $storeId
     * @return bool
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->config->isSetFlag(self::ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Check whether a store view offers the guest request form
     *
     * @param int $storeId
     * @return bool
     */
    public function isGuestFlowEnabled(int $storeId): bool
    {
        return $this->isEnabled($storeId)
            && $this->config->isSetFlag(self::GUEST_REQUESTS, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
