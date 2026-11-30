<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Controller;

use Hryvinskyi\GdprApi\Api\ArchiveAccessInterface;
use Hryvinskyi\GdprApi\Api\RequestRunnerInterface;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Accounts;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\AsksAsAGuest;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Container;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The download link of an export archive, which carries the request and a download token: the token is the
 * owner's proof, so the link serves whoever opens it, signed in or not
 * - with a valid token it streams the ZIP as an attachment no browser, proxy or search engine keeps;
 * - with any other token the page is not found, and that answer too is kept by no browser, proxy or full-page
 *   cache and indexed by no search engine, since its address carries a token; the full-page cache is on.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class ExportDownloadTest extends AbstractController
{
    use AsksAsAGuest;

    /**
     * @var array{request: string, token: string}|null The archive the test made
     */
    private ?array $archive = null;

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        if ($this->archive !== null) {
            $path = Container::get(ArchiveAccessInterface::class)
                ->open($this->archive['request'], $this->archive['token'])
                ->getPath();
            if (is_file($path)) {
                unlink($path);
            }
            $this->archive = null;
        }
        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testAValidTokenStreamsTheArchiveAsAPrivateAttachment(): void
    {
        $archive = $this->exportArchive();

        $response = $this->dispatchForTheAnswer(
            'gdpr/export/download/request/' . $archive['request'] . '/token/' . $archive['token']
        );

        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame('application/zip', $this->headerOf($response, 'Content-Type'));
        self::assertMatchesRegularExpression(
            '/^attachment; filename="personal-data-\d{4}-\d{2}-\d{2}\.zip"/',
            $this->headerOf($response, 'Content-Disposition')
        );
        self::assertStringContainsString('no-store', $this->headerOf($response, 'Cache-Control'));
        self::assertSame(['nofollow', 'noindex'], self::robotsDirectives($this->headerOf($response, 'X-Robots-Tag')));
        self::assertSame('no-referrer', $this->headerOf($response, 'Referrer-Policy'));
        ob_start();
        try {
            $response->sendContent();
        } finally {
            $sent = (string)ob_get_clean();
        }
        self::assertStringStartsWith("PK\x03\x04", $sent);
    }

    /**
     * @return void
     */
    #[Cache('full_page', true)]
    public function testAnyOtherTokenIsNotFoundInAnAnswerNobodyKeeps(): void
    {
        $archive = $this->exportArchive();

        $this->get('gdpr/export/download/request/' . $archive['request'] . '/token/' . str_repeat('0', 64));

        $this->assertNotFound();
        $this->assertPrivateAnswer();
        $this->assertNotIndexed();
        $this->assertNotCacheable();
    }

    /**
     * Make a customer's export archive and a download token for it
     *
     * @return array{request: string, token: string}
     */
    private function exportArchive(): array
    {
        $customerId = Accounts::create('download.' . bin2hex(random_bytes(4)) . '@example.com');
        $requestId = Accounts::service()->create($customerId, 'export')->getRequestId();
        Container::get(RequestRunnerInterface::class)->runNow($requestId);
        $link = Accounts::service()->issueDownloadLink($customerId, $requestId);
        if (preg_match('#/token/([0-9a-f]{64})/?\z#', $link, $token) !== 1) {
            throw new \LogicException('The download link holds no token.');
        }
        $this->archive = ['request' => $requestId, 'token' => $token[1]];

        return $this->archive;
    }

    /**
     * Route a storefront GET through the front controller and return what the action answers
     *
     * A download is a response of its own, which the application would send at once.
     *
     * @param string $uri
     * @return mixed
     */
    private function dispatchForTheAnswer(string $uri): mixed
    {
        $request = $this->httpRequest();
        $request->setMethod('GET');
        $request->setDispatched(false);
        $request->setRequestUri($uri);

        return Container::get(FrontControllerInterface::class)->dispatch($request);
    }

    /**
     * @param HttpResponse $response
     * @param string $name
     * @return string
     */
    private function headerOf(HttpResponse $response, string $name): string
    {
        $header = $response->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : '';
    }
}
