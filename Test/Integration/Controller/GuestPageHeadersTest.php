<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Controller;

use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\AsksAsAGuest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The guest form, its answer and the page it leads to are kept by no browser, proxy or full-page cache, indexed by
 * no search engine, and tell the pages they lead to nothing of their address, while the full-page cache is on
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
#[Cache('full_page', true)]
class GuestPageHeadersTest extends AbstractController
{
    use AsksAsAGuest;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->callFromANewAddress();
    }

    /**
     * @param string $method
     * @param string $uri
     * @param bool $page Whether the answer is a page rather than a redirect
     * @return void
     */
    #[DataProvider('answers')]
    public function testTheAnswerIsPrivate(string $method, string $uri, bool $page): void
    {
        $method === 'POST'
            ? $this->post($uri, ['order_number' => '', 'email' => '', 'type' => 'export'])
            : $this->get($uri);

        $this->assertPrivateAnswer();
        self::assertSame(!$page, $this->httpResponse()->isRedirect());
        if ($page) {
            $this->assertNotIndexed();
            $this->assertNotCacheable();
        }
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function answers(): array
    {
        return [
            'the form' => ['GET', 'gdpr/guest', true],
            'the answer to a claim' => ['POST', 'gdpr/guest/submit', false],
            'the page a claim leads to' => ['GET', 'gdpr/guest/sent', true],
        ];
    }
}
