<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Fixture;

use Hryvinskyi\GdprApi\Api\CustomerRequestManagementInterface;
use Hryvinskyi\GdprApi\Api\Data\RequestInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\CustomerRegistry;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Framework\App\ResourceConnection;

/**
 * Customer accounts of the default website, in its default store view unless another is given, created through
 * Magento's own customer fixture, and their requests as the customer service reads them
 *
 * The accounts are created inside the test's transaction, so the database isolation removes them.
 */
class Accounts
{
    /**
     * Password of every account
     */
    public const PASSWORD = 'password';

    /**
     * Create an account and return its id
     *
     * @param string $email
     * @param int $storeId Store view of the default website the account belongs to
     * @return int
     */
    public static function create(string $email, int $storeId = 1): int
    {
        Container::get(CustomerFixture::class)->apply([
            'email' => $email,
            'website_id' => 1,
            'store_id' => $storeId,
            'group_id' => 1,
            'password' => self::PASSWORD,
        ]);

        return (int)Container::get(CustomerRepositoryInterface::class)->get($email, 1)->getId();
    }

    /**
     * Lock an account as too many wrong passwords do, for a day from now
     *
     * @param int $customerId
     * @return void
     */
    public static function lock(int $customerId): void
    {
        $resource = Container::get(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName('customer_entity'),
            ['lock_expires' => gmdate('Y-m-d H:i:s', time() + 86400)],
            ['entity_id = ?' => $customerId]
        );
        Container::get(CustomerRegistry::class)->remove($customerId);
    }

    /**
     * The requests of an account, newest first
     *
     * @param int $customerId
     * @return list<array{string, string}> Type and status of each
     */
    public static function requests(int $customerId): array
    {
        return array_values(array_map(
            static fn (RequestInterface $request): array => [$request->getType(), $request->getStatus()],
            self::service()->getList($customerId)
        ));
    }

    /**
     * The customer service
     *
     * @return CustomerRequestManagementInterface
     */
    public static function service(): CustomerRequestManagementInterface
    {
        return Container::get(CustomerRequestManagementInterface::class);
    }
}
