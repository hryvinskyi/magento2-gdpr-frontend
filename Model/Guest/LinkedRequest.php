<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\RequestInterface;

/**
 * The request a confirm or cancel page is about: the one its link reads before the button is offered, or the one
 * the post has just confirmed or cancelled, for the page of the same answer
 *
 * One instance serves one storefront request; nothing is kept beyond it.
 */
class LinkedRequest
{
    /**
     * @var RequestInterface|null
     */
    private ?RequestInterface $request = null;

    /**
     * Remember the request the page is about
     *
     * @param RequestInterface $request
     * @return void
     */
    public function remember(RequestInterface $request): void
    {
        $this->request = $request;
    }

    /**
     * The request the page is about
     *
     * @return RequestInterface|null Null when the link read none in this storefront request
     */
    public function request(): ?RequestInterface
    {
        return $this->request;
    }
}
