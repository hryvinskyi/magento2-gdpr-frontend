<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Fixture;

use Hryvinskyi\Gdpr\Test\Integration\Fixture\Guests;
use Hryvinskyi\Gdpr\Test\Integration\Fixture\SentMails;
use Hryvinskyi\GdprSales\Test\Integration\Fixture\Orders;

/**
 * Guest orders placed through Magento's checkout, and the guest requests made for them with the link of the
 * confirmation e-mail
 *
 * Each order has a number and an e-mail address of its own, because the guest rate limit counts claims per order
 * number in a cache that outlives the test run. Everything is created inside the test's transaction.
 */
class GuestRequests
{
    /**
     * Place a guest order and return its number and e-mail address
     *
     * @return array{number: string, email: string}
     */
    public static function order(): array
    {
        $suffix = bin2hex(random_bytes(6));
        $order = ['number' => 'GF' . $suffix, 'email' => 'guest.' . $suffix . '@example.com'];
        Orders::place($order['email'], null, $order['number']);

        return $order;
    }

    /**
     * The billing postcode and lastname of every order {@see self::order()} places
     *
     * @return array{postcode: string, lastname: string}
     */
    public static function billing(): array
    {
        return ['postcode' => Orders::ADDRESS['postcode'], 'lastname' => Orders::ADDRESS['lastname']];
    }

    /**
     * Place a guest order, claim it, send the queued confirmation e-mail as the cron job does, and read the link the
     * guest is e-mailed
     *
     * @param string $type export, erase or anonymise
     * @return array{request: string, token: string}
     */
    public static function waitingForConfirmation(string $type = 'export'): array
    {
        $order = self::order();
        $mails = SentMails::capture();
        try {
            Guests::service(null, null, Guests::newClientAddress())->submit(
                Guests::claim($order['number'], $order['email'], null, self::billing()['postcode']),
                $type
            );
            Guests::sendQueuedConfirmations();
            $text = implode("\n", array_map(SentMails::text(...), $mails->messages));
        } finally {
            $mails->stop();
        }
        if (preg_match('#/gdpr/guest/confirm/request/([0-9a-f]{32})/token/([0-9a-f]{64})\b#', $text, $link) !== 1) {
            throw new \LogicException('The confirmation e-mail holds no confirmation link.');
        }

        return ['request' => $link[1], 'token' => $link[2]];
    }
}
