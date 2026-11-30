<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Fixture;

use Hryvinskyi\GdprApi\Api\AdminRequestManagementInterface;
use Hryvinskyi\GdprApi\Api\GuestRequestManagementInterface;
use Laminas\Http\Header\HeaderInterface;
use Laminas\Stdlib\Parameters;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\View\LayoutInterface;

/**
 * A shopper without an account on the storefront, one browser session across several requests
 *
 * For an {@see \Magento\TestFramework\TestCase\AbstractController}. Each request after the first starts from an empty
 * request and response, as the browser's next request does, while the session goes on. The shopper calls from an
 * address of its own, which the guest service reads for its rate limit: the counts outlive the test run.
 */
trait AsksAsAGuest
{
    /**
     * @var string Address the shopper calls from
     */
    private string $clientAddress = '';

    /**
     * Make the shopper call from an address no claim has come from, for the request and every one after it
     *
     * The guest service and the address reader it holds are built again for the next request, so they read the
     * address of this test's requests.
     *
     * @return void
     */
    private function callFromANewAddress(): void
    {
        $this->clientAddress = '10.' . random_int(0, 255) . '.' . random_int(0, 255) . '.' . random_int(1, 254);
        $this->_objectManager->removeSharedInstance(RemoteAddress::class);
        $this->_objectManager->removeSharedInstance(GuestRequestManagementInterface::class, true);
        $this->useClientAddress();
    }

    /**
     * Dispatch a storefront GET
     *
     * @param string $uri
     * @return void
     */
    private function get(string $uri): void
    {
        $this->httpRequest()->setMethod(HttpRequest::METHOD_GET);
        $this->dispatch($uri);
    }

    /**
     * Dispatch a storefront POST; without a form_key of its own it carries the session's
     *
     * @param string $uri
     * @param array<string, string> $fields
     * @return void
     */
    private function post(string $uri, array $fields = []): void
    {
        $request = $this->httpRequest();
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue($fields);
        $this->dispatch($uri);
    }

    /**
     * Start the shopper's next request: an empty request and response, in the same session
     *
     * The framework's reset of a request keeps the path the request first resolved, so the next dispatch would route
     * the previous address; a new request has none.
     *
     * @return void
     */
    private function nextRequest(): void
    {
        $request = $this->httpRequest();
        $request->_resetState();
        (new \ReflectionProperty(HttpRequest::class, 'originalPathInfo'))->setValue($request, '');
        $this->useClientAddress();
        $response = $this->httpResponse();
        $response->clearHeaders();
        $response->setHttpResponseCode(200);
        $response->setBody('');
    }

    /**
     * The value of a header of the response, or an empty string when it has none
     *
     * @param string $name
     * @return string
     */
    private function header(string $name): string
    {
        $header = $this->httpResponse()->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : '';
    }

    /**
     * The address the response redirects to, or an empty string
     *
     * @return string
     */
    private function location(): string
    {
        return $this->httpResponse()->isRedirect() ? $this->header('Location') : '';
    }

    /**
     * The body of the response
     *
     * @return string
     */
    private function body(): string
    {
        return Container::body($this->httpResponse());
    }

    /**
     * Assert that the answer is the storefront's page-not-found answer
     *
     * @return void
     */
    private function assertNotFound(): void
    {
        self::assertSame(404, $this->httpResponse()->getHttpResponseCode());
    }

    /**
     * Assert that no browser or proxy keeps the response, no search engine indexes it or follows its links, and a
     * page it leads to is told nothing of its address
     *
     * @return void
     */
    private function assertPrivateAnswer(): void
    {
        $cacheControl = $this->header('Cache-Control');
        self::assertMatchesRegularExpression('/\b(no-store|private|no-cache)\b/', $cacheControl);
        self::assertStringNotContainsString('public', $cacheControl);
        self::assertSame(['nofollow', 'noindex'], self::robotsDirectives($this->header('X-Robots-Tag')));
        self::assertSame('no-referrer', $this->header('Referrer-Policy'));
    }

    /**
     * Assert that the page the response rendered is one the full-page cache never stores
     *
     * With the cache built into Magento, a stored page still leaves with `no-store` headers, so the headers alone do
     * not show it; the layout that rendered the page decides.
     *
     * @return void
     */
    private function assertNotCacheable(): void
    {
        self::assertFalse(Container::get(LayoutInterface::class)->isCacheable());
    }

    /**
     * Assert that the page asks search engines neither to index it nor to follow its links
     *
     * @return void
     */
    private function assertNotIndexed(): void
    {
        $robots = preg_match('#<meta name="robots" content="([^"]*)"#i', $this->body(), $meta) === 1 ? $meta[1] : '';
        self::assertSame(['nofollow', 'noindex'], self::robotsDirectives($robots));
    }

    /**
     * The noindex and nofollow directives a robots value holds, in lower case and sorted
     *
     * Other directives, and the case and spacing they are written in, carry no meaning here.
     *
     * @param string $robots
     * @return list<string>
     */
    private static function robotsDirectives(string $robots): array
    {
        $directives = array_values(array_intersect(
            ['nofollow', 'noindex'],
            array_map('trim', explode(',', strtolower($robots)))
        ));
        sort($directives);

        return $directives;
    }

    /**
     * The status of a request, as the store holds it
     *
     * @param string $requestId
     * @return string
     */
    private function statusOf(string $requestId): string
    {
        return Container::get(AdminRequestManagementInterface::class)->get($requestId)->getStatus();
    }

    /**
     * Texts of the error messages the shopper is shown next
     *
     * A storefront redirect moves the session's messages into the messages cookie, so both are read.
     *
     * @return list<string>
     */
    private function errors(): array
    {
        return array_values(array_map(
            static fn (mixed $message): string => is_scalar($message) || $message instanceof \Stringable
                ? (string)$message
                : '',
            array_merge($this->getSessionMessages('error'), $this->getCookieMessages('error'))
        ));
    }

    /**
     * The storefront request, typed
     *
     * @return HttpRequest
     */
    private function httpRequest(): HttpRequest
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }

        return $request;
    }

    /**
     * The storefront response, typed
     *
     * @return HttpResponse
     */
    private function httpResponse(): HttpResponse
    {
        $response = $this->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('The storefront response is not an HTTP response.');
        }

        return $response;
    }

    /**
     * Put the shopper's address on the request
     *
     * @return void
     */
    private function useClientAddress(): void
    {
        if ($this->clientAddress === '') {
            return;
        }
        $request = $this->httpRequest();
        $server = $request->getServer();
        $values = $server instanceof Parameters ? $server->toArray() : [];
        $request->setServer(new Parameters(['REMOTE_ADDR' => $this->clientAddress] + $values));
    }
}
