<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Controller;

use Hryvinskyi\Gdpr\Model\Request\StoredRequest;
use Hryvinskyi\Gdpr\Test\Integration\Fixture\Guests;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\AsksAsAGuest;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\GuestRequests;
use Magento\Framework\Data\Form\FormKey;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The storefront form a shopper without an account sends a privacy request from:
 * - it asks for the order number, the order's e-mail address, a billing last name or postcode, and the request type,
 *   and posts them with the session's form key; the footer of the other pages links to it;
 * - a store view with the guests' requests or the privacy features off has neither the form nor the link;
 * - a claim that matches an order and one that matches none lead to the same page; only the first makes a request;
 * - a claim refused as incomplete or malformed says why and keeps the order number and the e-mail address for the
 *   form, never the last name or the postcode;
 * - a claim over the rate limit says when to try again instead of leading on.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class GuestRequestFormTest extends AbstractController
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
     * @return void
     */
    public function testTheFormAsksForTheClaimAndTheType(): void
    {
        $this->get('gdpr/guest');

        $page = $this->page();
        $form = ($page->query('//form[@method="post"][contains(@action, "/gdpr/guest/submit")]') ?: [])[0] ?? null;
        self::assertInstanceOf(\DOMElement::class, $form);
        self::assertSame(
            Container::get(FormKey::class)->getFormKey(),
            $page->evaluate('string(.//input[@name="form_key"]/@value)', $form)
        );
        foreach (['order_number', 'email', 'verify_value'] as $field) {
            self::assertCount(1, $page->query('.//input[@name="' . $field . '"]', $form) ?: [], $field);
        }
        self::assertSame(['lastname', 'postcode'], $this->values($page, './/select[@name="verify_by"]/option', $form));
        self::assertSame(
            ['export', 'erase', 'anonymise'],
            $this->values($page, './/input[@type="radio"][@name="type"]', $form)
        );
    }

    /**
     * @return void
     */
    public function testTheFooterOfAnotherPageLinksToTheForm(): void
    {
        $this->get('gdpr/guest/sent');

        self::assertMatchesRegularExpression(
            '#<a href="[^"]*/gdpr/guest/"[^>]*>\s*Privacy requests\s*</a>#',
            $this->body()
        );
    }

    /**
     * @return void
     */
    #[Config('hryvinskyi_gdpr/requests/guest_enabled', '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAStoreWithGuestRequestsOffHasNeitherTheFormNorTheLink(): void
    {
        $this->get('gdpr/guest');

        $this->assertNotFound();
        self::assertStringNotContainsString('/gdpr/guest/', $this->body());
    }

    /**
     * @return void
     */
    #[Config('hryvinskyi_gdpr/general/enabled', '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAStoreWithThePrivacyFeaturesOffHasNeitherTheFormNorTheLink(): void
    {
        $this->get('gdpr/guest');

        $this->assertNotFound();
        self::assertStringNotContainsString('/gdpr/guest/', $this->body());
    }

    /**
     * @return void
     */
    public function testAMatchingAndANonMatchingClaimLeadToTheSamePageAndOnlyTheMatchMakesARequest(): void
    {
        $order = GuestRequests::order();
        $billing = GuestRequests::billing();

        $this->post('gdpr/guest/submit', [
            'order_number' => $order['number'],
            'email' => $order['email'],
            'verify_by' => 'postcode',
            'verify_value' => $billing['postcode'],
            'type' => 'export',
        ]);
        $matched = $this->location();
        $this->nextRequest();
        $this->post('gdpr/guest/submit', [
            'order_number' => $order['number'],
            'email' => $order['email'],
            'verify_by' => 'lastname',
            'verify_value' => 'Not' . $billing['lastname'],
            'type' => 'erase',
        ]);

        self::assertMatchesRegularExpression('#/gdpr/guest/sent/?\z#', $matched);
        self::assertSame($matched, $this->location());
        self::assertSame([], $this->errors());
        self::assertSame(
            [['export', 'pending_confirmation']],
            array_map(
                static fn (StoredRequest $request): array => [$request->type->value, $request->status->value],
                Guests::openRequestsOf($order['email'])
            )
        );
    }

    /**
     * @return void
     */
    public function testARefusedClaimSaysWhyAndKeepsTheOrderNumberAndEmailButNotTheLastname(): void
    {
        $this->post('gdpr/guest/submit', [
            'order_number' => 'GF-KEPT-0042',
            'email' => 'not-an-address',
            'verify_by' => 'lastname',
            'verify_value' => 'Unkeptname',
            'type' => 'export',
        ]);
        $refused = $this->location();
        $errors = $this->errors();
        $this->nextRequest();
        $this->get('gdpr/guest');

        self::assertMatchesRegularExpression('#/gdpr/guest/?\z#', $refused);
        self::assertSame(['Enter the e-mail address of the order.'], $errors);
        $page = $this->page();
        self::assertSame('GF-KEPT-0042', $page->evaluate('string(//input[@name="order_number"]/@value)'));
        self::assertSame('not-an-address', $page->evaluate('string(//input[@name="email"]/@value)'));
        self::assertStringNotContainsString('Unkeptname', $this->body());
    }

    /**
     * @return void
     */
    #[Config('hryvinskyi_gdpr/requests/guest_rate_limit', '1', ScopeInterface::SCOPE_WEBSITE, 'base')]
    public function testAClaimOverTheRateLimitSaysWhenToTryAgainInsteadOfLeadingOn(): void
    {
        $claim = [
            'order_number' => 'GF' . bin2hex(random_bytes(6)),
            'email' => 'nobody@example.com',
            'verify_by' => 'lastname',
            'verify_value' => 'Nobody',
            'type' => 'export',
        ];
        $this->post('gdpr/guest/submit', $claim);
        $this->nextRequest();

        $this->post('gdpr/guest/submit', $claim);

        self::assertMatchesRegularExpression('#/gdpr/guest/?\z#', $this->location());
        self::assertCount(1, $this->errors());
        self::assertMatchesRegularExpression(
            '/^Too many attempts\. Please try again in \d+ minutes\.$/',
            $this->errors()[0]
        );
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

    /**
     * The value attributes of the elements a query finds, in their order
     *
     * @param \DOMXPath $page
     * @param string $query
     * @param \DOMElement $context
     * @return list<string>
     */
    private function values(\DOMXPath $page, string $query, \DOMElement $context): array
    {
        $values = [];
        foreach ($page->query($query, $context) ?: [] as $element) {
            $values[] = $element instanceof \DOMElement ? $element->getAttribute('value') : '';
        }

        return $values;
    }
}
