<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Unit\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\GuestClaimInterface;
use Hryvinskyi\GdprApi\Api\Data\GuestClaimInterfaceFactory;
use Hryvinskyi\GdprFrontend\Model\Guest\ClaimForm;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The guest form has one field for the value that proves the order, and a choice of what that value is: the billing
 * last name or the billing postcode. The claim carries the value as the one chosen, and as nothing when the choice is
 * neither, so the store refuses it as incomplete.
 */
class ClaimFormTest extends TestCase
{
    /**
     * @param string $verifyBy
     * @param string|null $lastname
     * @param string|null $postcode
     * @return void
     */
    #[DataProvider('choices')]
    public function testTheChoiceDecidesWhatTheValueProves(string $verifyBy, ?string $lastname, ?string $postcode): void
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(static fn (string $name): ?string => [
            'order_number' => '000000123',
            'email' => 'ann@example.com',
            'verify_by' => $verifyBy,
            'verify_value' => 'SW1A 1AA',
        ][$name] ?? null);
        $claims = $this->createMock(GuestClaimInterfaceFactory::class);
        $claims->method('create')->willReturnCallback(static fn (): GuestClaimInterface => new class implements
            GuestClaimInterface {
            /**
             * @var string
             */
            private string $orderNumber = '';

            /**
             * @var string
             */
            private string $email = '';

            /**
             * @var string|null
             */
            private ?string $lastname = null;

            /**
             * @var string|null
             */
            private ?string $postcode = null;

            public function getOrderNumber(): string
            {
                return $this->orderNumber;
            }

            public function setOrderNumber(string $orderNumber): GuestClaimInterface
            {
                $this->orderNumber = $orderNumber;

                return $this;
            }

            public function getEmail(): string
            {
                return $this->email;
            }

            public function setEmail(string $email): GuestClaimInterface
            {
                $this->email = $email;

                return $this;
            }

            public function getLastname(): ?string
            {
                return $this->lastname;
            }

            public function setLastname(?string $lastname): GuestClaimInterface
            {
                $this->lastname = $lastname;

                return $this;
            }

            public function getPostcode(): ?string
            {
                return $this->postcode;
            }

            public function setPostcode(?string $postcode): GuestClaimInterface
            {
                $this->postcode = $postcode;

                return $this;
            }
        });

        $claim = (new ClaimForm($request, $claims))->claim();

        self::assertSame([$lastname, $postcode], [$claim->getLastname(), $claim->getPostcode()]);
    }

    /**
     * @return array<string, array{string, string|null, string|null}>
     */
    public static function choices(): array
    {
        return [
            'the billing last name' => ['lastname', 'SW1A 1AA', null],
            'the billing postcode' => ['postcode', null, 'SW1A 1AA'],
            'neither' => ['email', null, null],
        ];
    }
}
