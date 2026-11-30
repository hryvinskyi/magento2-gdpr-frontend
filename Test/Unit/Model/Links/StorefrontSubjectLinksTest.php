<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Unit\Model\Links;

use Hryvinskyi\GdprApi\Api\SubjectLinksInterface;
use Hryvinskyi\GdprFrontend\Model\Config\PrivacyFeatures;
use Hryvinskyi\GdprFrontend\Model\Links\StorefrontSubjectLinks;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The storefront addresses e-mails and the download link point to:
 * - each is the route of its page in the store the link is for, without a session id, so a link built by cron for
 *   one store view never carries another store's address or the builder's session;
 * - a link that carries a token names the request and the token as route parameters;
 * - a store with the privacy features off has no privacy page to link to.
 */
class StorefrontSubjectLinksTest extends TestCase
{
    /**
     * Routes and parameters the URL builder was asked for, in order
     *
     * @var list<array{string, array<mixed>}>
     */
    private array $built = [];

    /**
     * @return void
     */
    public function testThePrivacyPageIsThePrivacyRouteOfTheStoreTheLinkIsFor(): void
    {
        $url = $this->links(true)->privacyPageUrl(3);

        self::assertSame('https://built.test/gdpr/privacy', $url);
        self::assertSame([['gdpr/privacy', ['_nosid' => true, '_scope' => 3]]], $this->built);
    }

    /**
     * @return void
     */
    public function testAStoreWithThePrivacyFeaturesOffHasNoPrivacyPage(): void
    {
        self::assertNull($this->links(false)->privacyPageUrl(3));
        self::assertSame([], $this->built);
    }

    /**
     * @param \Closure(SubjectLinksInterface): ?string $link
     * @param string $route
     * @return void
     */
    #[DataProvider('tokenLinks')]
    public function testATokenLinkNamesTheRequestAndTheTokenOnTheRouteOfItsPage(\Closure $link, string $route): void
    {
        $url = $link($this->links(true));

        self::assertSame('https://built.test/' . $route, $url);
        self::assertSame(
            [[$route, ['_nosid' => true, '_scope' => 4, 'request' => 'f00d', 'token' => 'c0ffee']]],
            $this->built
        );
    }

    /**
     * @return array<string, array{\Closure(SubjectLinksInterface): ?string, string}>
     */
    public static function tokenLinks(): array
    {
        return [
            'guest confirmation' => [
                static fn (SubjectLinksInterface $links): ?string => $links->guestConfirmUrl('f00d', 'c0ffee', 4),
                'gdpr/guest/confirm',
            ],
            'guest cancellation' => [
                static fn (SubjectLinksInterface $links): ?string => $links->guestCancelUrl('f00d', 'c0ffee', 4),
                'gdpr/guest/cancel',
            ],
            'archive download' => [
                static fn (SubjectLinksInterface $links): ?string => $links->downloadUrl('f00d', 'c0ffee', 4),
                'gdpr/export/download',
            ],
        ];
    }

    /**
     * The links over a URL builder that records each route and its parameters
     *
     * @param bool $privacyFeaturesOn Whether hryvinskyi_gdpr/general/enabled is on for store view 3
     * @return StorefrontSubjectLinks
     */
    private function links(bool $privacyFeaturesOn): StorefrontSubjectLinks
    {
        $urls = $this->createMock(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            function (?string $route = null, mixed $params = null): string {
                $params = is_array($params) ? $params : [];
                ksort($params);
                $this->built[] = [(string)$route, $params];

                return 'https://built.test/' . $route;
            }
        );
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturnCallback(
            static fn (string $path, string $scope = 'default', mixed $code = null): bool => $privacyFeaturesOn
                && $path === 'hryvinskyi_gdpr/general/enabled'
                && $scope === ScopeInterface::SCOPE_STORE
                && $code === 3
        );

        return new StorefrontSubjectLinks($urls, new PrivacyFeatures($config));
    }
}
