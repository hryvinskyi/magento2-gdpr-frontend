<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Fixture;

use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * The test application's object manager, typed as the class or interface asked for, and the body of a storefront
 * response as text
 */
class Container
{
    /**
     * Get the shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type Class or interface name
     * @return T
     */
    public static function get(string $type): object
    {
        $service = Bootstrap::getObjectManager()->get($type);
        if (!$service instanceof $type) {
            throw new \LogicException(sprintf('The container gave an object that is not a %s.', $type));
        }

        return $service;
    }

    /**
     * The body of a dispatched storefront response
     *
     * @param ResponseInterface $response
     * @return string
     */
    public static function body(ResponseInterface $response): string
    {
        $body = $response instanceof HttpResponse ? $response->getBody() : null;
        if (!is_string($body)) {
            throw new \LogicException('The storefront response has no body.');
        }

        return $body;
    }
}
