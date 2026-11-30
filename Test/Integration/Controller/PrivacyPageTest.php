<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Controller;

use Hryvinskyi\Gdpr\Test\Integration\Fixture\Requests;
use Hryvinskyi\GdprApi\Api\Data\RequestStatus;
use Hryvinskyi\GdprApi\Api\Data\RequestType;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Accounts;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Container;
use Magento\Customer\Model\Session;
use Magento\Framework\Data\Form\FormKey;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The signed-in customer's Privacy Settings page on the storefront:
 * - My Account links to it;
 * - it lists the customer's requests with their status, the moment each was made in the store's timezone, and the
 *   date by which the store must respond, as that calendar date;
 * - its export, erase and anonymise forms post with the session's form key;
 * - the warning before an erase or an anonymise tells the delay such a request actually gets, which never exceeds
 *   the longest delay the store allows;
 * - a request whose run failed is told as one that could not be completed, never as one being prepared or one the
 *   customer can still cancel.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class PrivacyPageTest extends AbstractController
{
    /**
     * @return void
     */
    protected function tearDown(): void
    {
        Container::get(Session::class)->logout();
        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testMyAccountLinksToPrivacySettings(): void
    {
        $this->signIn(Accounts::create('navigation@example.com'));

        $this->dispatch('customer/account');

        self::assertMatchesRegularExpression(
            '#<a href="[^"]*/gdpr/privacy/"[^>]*>\s*Privacy Settings\s*</a>#',
            Container::body($this->getResponse())
        );
    }

    /**
     * @return void
     */
    #[Config('general/locale/timezone', 'America/Los_Angeles', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePageListsTheCustomersRequestWithItsStatusAndDates(): void
    {
        $customerId = Accounts::create('listed@example.com');
        $request = Accounts::service()->create($customerId, 'export');
        $this->signIn($customerId);

        $this->dispatch('gdpr/privacy');

        $body = Container::body($this->getResponse());
        self::assertStringContainsString('Copy of your data', $body);
        self::assertStringContainsString('Scheduled', $body);
        $requestedAt = (new \DateTimeImmutable($request->getRequestedAt()))
            ->setTimezone(new \DateTimeZone('America/Los_Angeles'));
        self::assertMatchesRegularExpression(
            '#' . $requestedAt->format('M j, Y') . '.{1,3}' . $requestedAt->format('g:i') . '#u',
            $body
        );
        $respondBy = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->getRespondBy())
            ?: throw new \LogicException('The respond-by date is not a date.');
        self::assertStringContainsString($respondBy->format('M j, Y'), $body);
    }

    /**
     * @return void
     */
    public function testTheExportEraseAndAnonymiseFormsPostWithTheSessionFormKey(): void
    {
        $this->signIn(Accounts::create('forms@example.com'));

        $this->dispatch('gdpr/privacy');

        $page = new \DOMDocument();
        libxml_use_internal_errors(true);
        $page->loadHTML(Container::body($this->getResponse()));
        libxml_clear_errors();
        $forms = new \DOMXPath($page);
        $formKey = Container::get(FormKey::class)->getFormKey();
        $found = [];
        foreach ($forms->query('//form[@method="post"]') ?: [] as $form) {
            if (!$form instanceof \DOMElement) {
                continue;
            }
            $type = $forms->evaluate('string(.//input[@name="type"]/@value)', $form);
            $key = $forms->evaluate('string(.//input[@name="form_key"]/@value)', $form);
            $found[] = [
                preg_replace('#^.*/(gdpr/privacy/[a-z]+)/?$#', '$1', $form->getAttribute('action')),
                is_string($type) ? $type : '',
                $key === $formKey,
            ];
        }

        self::assertContains(['gdpr/privacy/export', '', true], $found);
        self::assertContains(['gdpr/privacy/erase', 'erase', true], $found);
        self::assertContains(['gdpr/privacy/erase', 'anonymise', true], $found);
    }

    /**
     * @return void
     */
    #[Config('hryvinskyi_gdpr/requests/destructive_delay_minutes', '20000', ScopeInterface::SCOPE_WEBSITE, 'base')]
    public function testTheWarningTellsTheLongestDelayWhenTheSettingIsBeyondIt(): void
    {
        $this->signIn(Accounts::create('long.delay@example.com'));

        $this->dispatch('gdpr/privacy');

        self::assertStringContainsString(
            'The request runs 10080 minutes after you send it.',
            Container::body($this->getResponse())
        );
    }

    /**
     * @return void
     */
    public function testFailedRequestsAreToldAsNotCompletedAndOfferNoCancel(): void
    {
        $customerId = Accounts::create('failed.requests@example.com');
        $requests = Requests::fromContainer();
        $requests->insert(RequestType::Export, Requests::subjectKey(), RequestStatus::Failed, customerId: $customerId);
        $requests->insert(RequestType::Erase, Requests::subjectKey(), RequestStatus::Failed, customerId: $customerId);
        $this->signIn($customerId);

        $this->dispatch('gdpr/privacy');

        $body = Container::body($this->getResponse());
        self::assertStringContainsString(
            'We could not complete your request for a copy of your data. The store has been told.',
            $body
        );
        self::assertStringContainsString(
            'You already have a request to delete or anonymise your account. '
            . 'It could not be completed. The store has been told.',
            preg_replace('/\s+/', ' ', $body) ?? ''
        );
        self::assertStringNotContainsString('A copy of your data is being prepared.', $body);
        self::assertStringNotContainsString('You can cancel it while it waits.', $body);
        self::assertStringNotContainsString('/gdpr/privacy/cancel/', $body);
    }

    /**
     * Sign a customer in on the storefront session
     *
     * @param int $customerId
     * @return void
     */
    private function signIn(int $customerId): void
    {
        Container::get(Session::class)->loginById($customerId);
    }
}
