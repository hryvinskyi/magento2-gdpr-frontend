<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Where the button of a confirm or cancel page posts: the page's own address, the request without its token
 */
class GuestLinkForm implements ArgumentInterface
{
    /**
     * @param RequestInterface $httpRequest
     * @param UrlInterface $urls
     */
    public function __construct(
        private readonly RequestInterface $httpRequest,
        private readonly UrlInterface $urls
    ) {
    }

    /**
     * Get the address the button of a page of the route posts to
     *
     * @param string $route
     * @return string
     */
    public function getActionUrl(string $route): string
    {
        $requestId = $this->httpRequest->getParam('request');

        return $this->urls->getUrl(
            $route,
            ['request' => is_string($requestId) ? $requestId : '', '_nosid' => true]
        );
    }
}
