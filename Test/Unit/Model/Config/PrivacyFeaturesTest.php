<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Unit\Model\Config;

use Hryvinskyi\GdprFrontend\Model\Config\PrivacyFeatures;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A store view offers the guest request form only while both its privacy features and its guests' requests are on
 */
class PrivacyFeaturesTest extends TestCase
{
    /**
     * @param bool $privacyFeatures
     * @param bool $guestRequests
     * @param bool $offered
     * @return void
     */
    #[DataProvider('switches')]
    public function testTheGuestFormIsOfferedOnlyWhileBothSwitchesOfTheStoreViewAreOn(
        bool $privacyFeatures,
        bool $guestRequests,
        bool $offered
    ): void {
        $config = $this->createMock(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturnCallback(
            static fn (string $path, string $scope, mixed $storeId): bool => $scope === ScopeInterface::SCOPE_STORE
                && $storeId === 3
                && match ($path) {
                    'hryvinskyi_gdpr/general/enabled' => $privacyFeatures,
                    'hryvinskyi_gdpr/requests/guest_enabled' => $guestRequests,
                    default => false,
                }
        );

        self::assertSame($offered, (new PrivacyFeatures($config))->isGuestFlowEnabled(3));
    }

    /**
     * @return array<string, array{bool, bool, bool}>
     */
    public static function switches(): array
    {
        return [
            'both on' => [true, true, true],
            'the privacy features off' => [false, true, false],
            'the guests\' requests off' => [true, false, false],
        ];
    }
}
