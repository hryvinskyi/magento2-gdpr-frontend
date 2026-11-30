<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Notices;

use Hryvinskyi\GdprApi\Api\Data\RequestType;
use Magento\Framework\Phrase;

/**
 * The titles of the pages a shopper without an account sends and manages a privacy request on, one method each, and
 * the kinds of request in the words of those pages
 */
class GuestNotices
{
    /**
     * Title of the guest request form
     *
     * @return Phrase
     */
    public function formTitle(): Phrase
    {
        return __('Privacy requests');
    }

    /**
     * Title of the page every claim leads to
     *
     * @return Phrase
     */
    public function sentTitle(): Phrase
    {
        return __('Check your e-mail');
    }

    /**
     * Title of the page that offers to confirm a request
     *
     * @return Phrase
     */
    public function confirmTitle(): Phrase
    {
        return __('Confirm your privacy request');
    }

    /**
     * Title of the page that tells a request is confirmed
     *
     * @return Phrase
     */
    public function confirmedTitle(): Phrase
    {
        return __('Privacy request confirmed');
    }

    /**
     * Title of the page that offers to cancel a request
     *
     * @return Phrase
     */
    public function cancelTitle(): Phrase
    {
        return __('Cancel your privacy request');
    }

    /**
     * Title of the page that tells a request is cancelled
     *
     * @return Phrase
     */
    public function cancelledTitle(): Phrase
    {
        return __('Privacy request cancelled');
    }

    /**
     * Title of the page a link that is not valid leads to
     *
     * @return Phrase
     */
    public function linkNotValidTitle(): Phrase
    {
        return __('Privacy request');
    }

    /**
     * Title of the page that answers an address that leads nowhere
     *
     * @return Phrase
     */
    public function notFoundTitle(): Phrase
    {
        return __('Page not found');
    }

    /**
     * A kind of request, as a guest's pages name it
     *
     * @param RequestType $type
     * @return Phrase
     */
    public function typeLabel(RequestType $type): Phrase
    {
        return match ($type) {
            RequestType::Export => __('A copy of your data'),
            RequestType::Erase => __('Deletion of your data'),
            RequestType::Anonymise => __('Anonymisation of your data'),
        };
    }
}
