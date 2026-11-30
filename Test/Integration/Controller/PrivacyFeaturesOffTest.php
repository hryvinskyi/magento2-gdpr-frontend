<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Controller;

use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Accounts;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Container;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The store view a customer's account belongs to decides whether Privacy Settings are offered, as it decides whether
 * the customer's requests are accepted, whichever store view the customer browses:
 * - with the privacy features off in the account's store view, My Account has no link to the page and the page is
 *   not found, also while the browsed store view has them on;
 * - with them on in the account's store view, the link and the page are there, also while the browsed store view
 *   has them off.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class PrivacyFeaturesOffTest extends AbstractController
{
    /**
     * Code of the store view of the default website that is not its default one
     */
    private const OTHER_STORE = 'fixture_second_store';

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        Container::get(Session::class)->logout();
        $this->browse('default');
        parent::tearDown();
    }

    /**
     * @return void
     */
    #[Config('hryvinskyi_gdpr/general/enabled', '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testMyAccountHasNoPrivacySettingsWhileTheStoreHasThePrivacyFeaturesOff(): void
    {
        $this->signIn(Accounts::create('navigation.off@example.com'));

        $this->dispatch('customer/account');

        $body = Container::body($this->getResponse());
        self::assertStringContainsString('/customer/account/edit/', $body);
        self::assertStringNotContainsString('/gdpr/privacy/', $body);
        self::assertStringNotContainsString('Privacy Settings', $body);
    }

    /**
     * @return void
     */
    #[Config('hryvinskyi_gdpr/general/enabled', '0', ScopeInterface::SCOPE_STORE, 'default')]
    public function testThePageIsNotFoundWhileTheStoreHasThePrivacyFeaturesOff(): void
    {
        $this->signIn(Accounts::create('page.off@example.com'));

        $this->dispatch('gdpr/privacy');

        $this->assert404NotFound();
    }

    /**
     * @return void
     */
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('hryvinskyi_gdpr/general/enabled', '0', ScopeInterface::SCOPE_STORE, self::OTHER_STORE)]
    public function testThePageIsShownWhileOnlyTheBrowsedStoreHasThePrivacyFeaturesOff(): void
    {
        $this->signIn(Accounts::create('browsed.off.page@example.com'));
        $this->browse(self::OTHER_STORE);

        $this->dispatch('gdpr/privacy');

        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame(200, $response->getHttpResponseCode());
        self::assertStringContainsString('Your requests', Container::body($response));
    }

    /**
     * @return void
     */
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('hryvinskyi_gdpr/general/enabled', '0', ScopeInterface::SCOPE_STORE, self::OTHER_STORE)]
    public function testMyAccountLinksToThePageWhileOnlyTheBrowsedStoreHasThePrivacyFeaturesOff(): void
    {
        $this->signIn(Accounts::create('browsed.off.link@example.com'));
        $this->browse(self::OTHER_STORE);

        $this->dispatch('customer/account');

        self::assertMatchesRegularExpression(
            '#<a href="[^"]*/gdpr/privacy/"[^>]*>\s*Privacy Settings\s*</a>#',
            Container::body($this->getResponse())
        );
    }

    /**
     * @return void
     */
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('hryvinskyi_gdpr/general/enabled', '0', ScopeInterface::SCOPE_STORE, self::OTHER_STORE)]
    public function testThePageIsNotFoundWhileOnlyTheAccountsStoreHasThePrivacyFeaturesOff(): void
    {
        $this->signIn(Accounts::create('account.off.page@example.com', $this->storeId(self::OTHER_STORE)));

        $this->dispatch('gdpr/privacy');

        $this->assert404NotFound();
    }

    /**
     * @return void
     */
    #[DataFixtureBeforeTransaction('Magento/Store/_files/second_store.php')]
    #[Config('hryvinskyi_gdpr/general/enabled', '0', ScopeInterface::SCOPE_STORE, self::OTHER_STORE)]
    public function testMyAccountHasNoLinkToThePageWhileOnlyTheAccountsStoreHasThePrivacyFeaturesOff(): void
    {
        $this->signIn(Accounts::create('account.off.link@example.com', $this->storeId(self::OTHER_STORE)));

        $this->dispatch('customer/account');

        $body = Container::body($this->getResponse());
        self::assertStringContainsString('/customer/account/edit/', $body);
        self::assertStringNotContainsString('/gdpr/privacy/', $body);
    }

    /**
     * Browse the storefront in a store view
     *
     * @param string $code
     * @return void
     */
    private function browse(string $code): void
    {
        Container::get(StoreManagerInterface::class)->setCurrentStore($code);
    }

    /**
     * The id of a store view
     *
     * @param string $code
     * @return int
     */
    private function storeId(string $code): int
    {
        return (int)Container::get(StoreManagerInterface::class)->getStore($code)->getId();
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
