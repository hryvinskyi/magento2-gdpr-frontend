<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Magento\Framework\Session\SessionManager;
use Magento\Framework\Session\Storage;

/**
 * What the guest form shows again after a claim was refused: the order number and the e-mail address, once
 *
 * The billing last name and postcode are never kept: they are what proves the order, and the session is no place
 * for them.
 */
class ClaimFormData
{
    /**
     * Session key of the kept fields
     */
    private const KEY = 'claim_form_data';

    /**
     * @param SessionManager $session The guest pages' own session namespace, which binds its storage to the
     *     visitor's session when it starts; the framework's session contract reads none of its data
     * @param Storage $storage The data of that namespace, written here: the session writes only through magic
     *     methods
     */
    public function __construct(
        private readonly SessionManager $session,
        private readonly Storage $storage
    ) {
    }

    /**
     * Keep the order number and e-mail address of a refused claim for the form
     *
     * @param string $orderNumber
     * @param string $email
     * @return void
     */
    public function keep(string $orderNumber, string $email): void
    {
        $this->storage->setData(self::KEY, ['order_number' => $orderNumber, 'email' => $email]);
    }

    /**
     * Take what was kept, and keep it no longer
     *
     * @return array{order_number: string, email: string}
     */
    public function take(): array
    {
        $kept = $this->session->getData(self::KEY, true);
        $kept = is_array($kept) ? $kept : [];

        return [
            'order_number' => is_string($kept['order_number'] ?? null) ? $kept['order_number'] : '',
            'email' => is_string($kept['email'] ?? null) ? $kept['email'] : '',
        ];
    }
}
