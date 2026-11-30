<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Notices;

use Magento\Framework\Phrase;

/**
 * The sentences the Privacy Settings page and its actions tell the customer, one method each
 */
class PrivacyNotices
{
    /**
     * Title of the Privacy Settings page
     *
     * @return Phrase
     */
    public function pageTitle(): Phrase
    {
        return __('Privacy Settings');
    }

    /**
     * An export was requested
     *
     * @return Phrase
     */
    public function exportRequested(): Phrase
    {
        return __(
            'We have received your request for a copy of your data. We will e-mail you when it is ready to download.'
        );
    }

    /**
     * An erase or an anonymise was requested
     *
     * @return Phrase
     */
    public function destructiveRequested(): Phrase
    {
        return __(
            'We have received your request. It runs after the waiting time, and you can cancel it here until then.'
        );
    }

    /**
     * A request was cancelled
     *
     * @return Phrase
     */
    public function cancelled(): Phrase
    {
        return __('Your request has been cancelled.');
    }

    /**
     * The password given for a destructive request is not the account's
     *
     * @return Phrase
     */
    public function wrongPassword(): Phrase
    {
        return __('The password is not correct.');
    }

    /**
     * A destructive request was sent without the confirmation that the customer understands its consequences
     *
     * @return Phrase
     */
    public function consequencesNotConfirmed(): Phrase
    {
        return __('Please confirm that you understand the consequences.');
    }

    /**
     * An action failed for a reason that is not told to the customer
     *
     * @return Phrase
     */
    public function unexpectedError(): Phrase
    {
        return __('We could not complete your request. Please try again later.');
    }
}
