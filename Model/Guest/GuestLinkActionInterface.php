<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;

/**
 * One thing a guest does to a request with the access token of an e-mailed link: its pages and the call itself
 */
interface GuestLinkActionInterface
{
    /**
     * Route of the action's pages, which take the request and, from the e-mail, the token as parameters
     *
     * @return string
     */
    public function route(): string;

    /**
     * Title of the page that offers the button
     *
     * @return Phrase
     */
    public function pageTitle(): Phrase;

    /**
     * Layout handle of the page that offers the button
     *
     * @return string
     */
    public function pageHandle(): string;

    /**
     * Title of the page that tells the outcome
     *
     * @return Phrase
     */
    public function doneTitle(): Phrase;

    /**
     * Layout handle of the page that tells the outcome
     *
     * @return string
     */
    public function doneHandle(): string;

    /**
     * Check whether the page offers the button for a request the link reads
     *
     * A link stays live for as long as its token still cancels the request, so a live link alone does not mean
     * the action can still be done.
     *
     * @param RequestInterface $request
     * @return bool
     */
    public function isOfferedFor(RequestInterface $request): bool;

    /**
     * Act on the request with its token
     *
     * @param string $requestId
     * @param string $token
     * @return RequestInterface The request after the action
     * @throws NoSuchEntityException When the store refuses the request or the token
     */
    public function perform(string $requestId, string $token): RequestInterface;
}
