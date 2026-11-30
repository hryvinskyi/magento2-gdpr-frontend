<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Format;

use IntlDateFormatter;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The moments and dates of a request as the current store view tells them
 *
 * - A moment is stored in UTC and told in the store view's timezone and locale, date and time.
 * - A calendar date is told as that same day in the store view's locale, whatever its timezone.
 */
class StoreMoments
{
    /**
     * @param TimezoneInterface $timezone
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        private readonly TimezoneInterface $timezone,
        private readonly StoreManagerInterface $stores
    ) {
    }

    /**
     * A moment stored in UTC, in the current store view's timezone and locale
     *
     * The timezone is passed on: Magento's formatter otherwise keeps the zone written in the value.
     *
     * @param string $utc ISO 8601 date and time in UTC
     * @return string
     */
    public function moment(string $utc): string
    {
        return $this->timezone->formatDateTime(
            $utc,
            IntlDateFormatter::MEDIUM,
            IntlDateFormatter::SHORT,
            null,
            $this->storeTimezone()
        );
    }

    /**
     * A calendar date in the current store view's locale, as the same day whatever the store's timezone
     *
     * @param string $date Y-m-d
     * @return string
     */
    public function calendarDate(string $date): string
    {
        return $this->timezone->formatDateTime($date, IntlDateFormatter::MEDIUM, IntlDateFormatter::NONE, null, 'UTC');
    }

    /**
     * The timezone of the current store view
     *
     * @return string
     */
    private function storeTimezone(): string
    {
        $timezone = $this->timezone->getConfigTimezone(
            ScopeInterface::SCOPE_STORE,
            (string)$this->stores->getStore()->getId()
        );

        return $timezone !== '' ? $timezone : 'UTC';
    }
}
