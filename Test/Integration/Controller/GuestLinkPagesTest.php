<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Controller;

use Hryvinskyi\Gdpr\Test\Integration\Fixture\Guests;
use Hryvinskyi\GdprApi\Api\AdminRequestManagementInterface;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\AsksAsAGuest;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\GuestRequests;
use Magento\Framework\Data\Form\FormKey;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The confirm and cancel links of a guest's e-mails, which carry the request and its access token:
 * - opening a link keeps the token in the session and goes to an address without it, so the token reaches neither
 *   the scripts of the page, nor the browser's history, nor any address the page leads to; it changes nothing;
 * - that address names the request, by its type and when it was made, and offers one button, a post with the
 *   session's form key; it changes nothing either, because mail scanners open links;
 * - the post confirms, or cancels, the request with the token the session holds, and tells the outcome;
 * - a post or a page in a session that holds no token for the request, a token the store refuses and a link
 *   whose token is malformed all show that the link is not valid any more, never under an address with a token;
 * - the confirm link of a request that was already confirmed offers no confirmation: its token still cancels the
 *   request, but there is nothing left to confirm;
 * - none of these pages prints the token, and none is kept by a browser, a proxy, the full-page cache or a search
 *   engine; the full-page cache is on.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
#[Cache('full_page', true)]
class GuestLinkPagesTest extends AbstractController
{
    use AsksAsAGuest;

    /**
     * The sentence of a link that is not valid
     */
    private const NOT_VALID = 'This link is not valid any more.';

    /**
     * @param string $route
     * @return void
     */
    #[DataProvider('links')]
    #[Config('general/locale/timezone', 'America/Los_Angeles', ScopeInterface::SCOPE_STORE, 'default')]
    public function testTheLinkGoesToAnAddressWithoutTheTokenThatOffersTheButtonAndChangesNothing(string $route): void
    {
        $pending = GuestRequests::waitingForConfirmation();

        $this->get($route . '/request/' . $pending['request'] . '/token/' . $pending['token']);
        $redirect = $this->location();
        $this->assertPrivateAnswer();
        $this->nextRequest();
        $this->get($route . '/request/' . $pending['request']);

        self::assertMatchesRegularExpression('#/' . $route . '/request/' . $pending['request'] . '/?\z#', $redirect);
        $this->assertPrivateAnswer();
        $this->assertNotIndexed();
        $this->assertNotCacheable();
        $page = $this->page();
        $form = ($page->query('//form[@method="post"][.//button[@type="submit"]]') ?: [])[0] ?? null;
        self::assertInstanceOf(\DOMElement::class, $form);
        self::assertSame($redirect, $form->getAttribute('action'));
        self::assertSame(
            Container::get(FormKey::class)->getFormKey(),
            $page->evaluate('string(.//input[@name="form_key"]/@value)', $form)
        );
        self::assertStringNotContainsString($pending['token'], $this->body());
        self::assertSame('pending_confirmation', $this->statusOf($pending['request']));
        $requestedAt = (new \DateTimeImmutable(
            Container::get(AdminRequestManagementInterface::class)->get($pending['request'])->getRequestedAt()
        ))->setTimezone(new \DateTimeZone('America/Los_Angeles'));
        self::assertMatchesRegularExpression(
            '#A copy of your data, requested on ' . $requestedAt->format('M j, Y') . '.{1,3}'
            . $requestedAt->format('g:i') . '#u',
            $this->body(),
            'The page names the request it acts on: its type and when it was made, in the store\'s timezone.'
        );
    }

    /**
     * @param string $route
     * @param string $status
     * @param string $told
     * @return void
     */
    #[DataProvider('outcomes')]
    #[Config('general/locale/timezone', 'America/Los_Angeles', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePostActsWithTheTokenTheSessionHolds(string $route, string $status, string $told): void
    {
        $pending = GuestRequests::waitingForConfirmation();
        $this->get($route . '/request/' . $pending['request'] . '/token/' . $pending['token']);
        $this->nextRequest();

        $this->post($route . '/request/' . $pending['request']);

        self::assertSame($status, $this->statusOf($pending['request']));
        $this->assertPrivateAnswer();
        $this->assertNotIndexed();
        $this->assertNotCacheable();
        self::assertStringContainsString($told, $this->body());
        self::assertStringNotContainsString($pending['token'], $this->body());
        if ($status === 'scheduled') {
            $runsAfter = Container::get(AdminRequestManagementInterface::class)
                ->get($pending['request'])
                ->getExecuteAfter();
            self::assertNotNull($runsAfter);
            $local = (new \DateTimeImmutable($runsAfter))->setTimezone(new \DateTimeZone('America/Los_Angeles'));
            self::assertMatchesRegularExpression(
                '#' . $local->format('M j, Y') . '.{1,3}' . $local->format('g:i') . '#u',
                $this->body(),
                'The confirmed page tells when the request runs, in the store\'s timezone.'
            );
        }
    }

    /**
     * @param string $route
     * @param string $method
     * @return void
     */
    #[DataProvider('withoutAToken')]
    public function testASessionThatHoldsNoTokenForTheRequestShowsThatTheLinkIsNotValid(
        string $route,
        string $method
    ): void {
        $uri = $route . '/request/' . bin2hex(random_bytes(16));

        $method === 'POST' ? $this->post($uri) : $this->get($uri);

        self::assertStringContainsString(self::NOT_VALID, $this->body());
        self::assertCount(0, $this->page()->query('//form[contains(@action, "/' . $route . '/")]') ?: []);
        $this->assertPrivateAnswer();
        $this->assertNotIndexed();
        $this->assertNotCacheable();
    }

    /**
     * @param string $method
     * @return void
     */
    #[DataProvider('afterTheLink')]
    public function testATokenTheStoreRefusesShowsThatTheLinkIsNotValidAndChangesNothing(string $method): void
    {
        $pending = GuestRequests::waitingForConfirmation();
        $this->get('gdpr/guest/confirm/request/' . $pending['request'] . '/token/' . str_repeat('0', 64));
        $this->nextRequest();

        $uri = 'gdpr/guest/confirm/request/' . $pending['request'];
        $method === 'POST' ? $this->post($uri) : $this->get($uri);

        self::assertStringContainsString(self::NOT_VALID, $this->body());
        self::assertSame('pending_confirmation', $this->statusOf($pending['request']));
    }

    /**
     * @return void
     */
    public function testTheConfirmLinkOfAConfirmedRequestOffersNoConfirmation(): void
    {
        $pending = GuestRequests::waitingForConfirmation();
        Guests::service()->confirm($pending['request'], $pending['token']);
        $this->get('gdpr/guest/confirm/request/' . $pending['request'] . '/token/' . $pending['token']);
        $this->nextRequest();

        $this->get('gdpr/guest/confirm/request/' . $pending['request']);

        self::assertStringContainsString(self::NOT_VALID, $this->body());
        self::assertCount(0, $this->page()->query('//form[contains(@action, "/gdpr/guest/confirm/")]') ?: []);
        self::assertSame('scheduled', $this->statusOf($pending['request']));
    }

    /**
     * @return void
     */
    public function testALinkWithAMalformedTokenGoesToTheAddressWithoutItWhichShowsThatTheLinkIsNotValid(): void
    {
        $requestId = bin2hex(random_bytes(16));

        $this->get('gdpr/guest/confirm/request/' . $requestId . '/token/not-a-token');
        $redirect = $this->location();
        $this->nextRequest();
        $this->get('gdpr/guest/confirm/request/' . $requestId);

        self::assertMatchesRegularExpression('#/gdpr/guest/confirm/request/' . $requestId . '/?\z#', $redirect);
        self::assertStringContainsString(self::NOT_VALID, $this->body());
        self::assertStringNotContainsString('not-a-token', $this->body());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function afterTheLink(): array
    {
        return ['the page' => ['GET'], 'the post' => ['POST']];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function links(): array
    {
        return ['confirm' => ['gdpr/guest/confirm'], 'cancel' => ['gdpr/guest/cancel']];
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function outcomes(): array
    {
        return [
            'confirm' => ['gdpr/guest/confirm', 'scheduled', 'Your request is confirmed.'],
            'cancel' => ['gdpr/guest/cancel', 'cancelled', 'Your request has been cancelled.'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function withoutAToken(): array
    {
        return [
            'the confirm post' => ['gdpr/guest/confirm', 'POST'],
            'the cancel post' => ['gdpr/guest/cancel', 'POST'],
            'the confirm page' => ['gdpr/guest/confirm', 'GET'],
        ];
    }

    /**
     * The page of the response, for queries
     *
     * @return \DOMXPath
     */
    private function page(): \DOMXPath
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML($this->body());
        libxml_clear_errors();

        return new \DOMXPath($document);
    }
}
