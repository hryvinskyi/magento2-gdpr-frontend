<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Links;

use Hryvinskyi\GdprApi\Api\SubjectLinksInterface;
use Hryvinskyi\GdprFrontend\Model\Config\PrivacyFeatures;
use Magento\Framework\UrlInterface;

/**
 * The addresses of this module's storefront pages, for e-mails and download links
 *
 * - Every address is built for the store view the link is for, never the current one, because e-mails are sent from
 *   cron and the admin as well as from the storefront; and without a session id, because it is read in another
 *   browser.
 * - A link that carries a token names the request and the token as route parameters of its page.
 * - A store view with the privacy features off has no privacy page; the guest and download pages still answer
 *   their own links.
 */
class StorefrontSubjectLinks implements SubjectLinksInterface
{
    /**
     * Route of the signed-in customer's privacy page
     */
    private const PRIVACY_PAGE = 'gdpr/privacy';

    /**
     * Route of the page that confirms a guest's request
     */
    private const GUEST_CONFIRM = 'gdpr/guest/confirm';

    /**
     * Route of the page that cancels a guest's request
     */
    private const GUEST_CANCEL = 'gdpr/guest/cancel';

    /**
     * Route that downloads an export archive
     */
    private const DOWNLOAD = 'gdpr/export/download';

    /**
     * @param UrlInterface $urlBuilder Storefront URL builder of its own, so the store set on it reaches no other
     *     address of the request
     * @param PrivacyFeatures $features
     */
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly PrivacyFeatures $features
    ) {
    }

    /**
     * @inheritDoc
     */
    public function privacyPageUrl(int $storeId): ?string
    {
        if (!$this->features->isEnabled($storeId)) {
            return null;
        }

        return $this->urlBuilder->getUrl(self::PRIVACY_PAGE, $this->storeParams($storeId));
    }

    /**
     * @inheritDoc
     */
    public function guestConfirmUrl(string $requestId, string $token, int $storeId): ?string
    {
        return $this->tokenLink(self::GUEST_CONFIRM, $requestId, $token, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function guestCancelUrl(string $requestId, string $token, int $storeId): ?string
    {
        return $this->tokenLink(self::GUEST_CANCEL, $requestId, $token, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function downloadUrl(string $requestId, string $token, int $storeId): ?string
    {
        return $this->tokenLink(self::DOWNLOAD, $requestId, $token, $storeId);
    }

    /**
     * The address of a page that takes a request and its token
     *
     * @param string $route
     * @param string $requestId
     * @param string $token
     * @param int $storeId
     * @return string
     */
    private function tokenLink(string $route, string $requestId, string $token, int $storeId): string
    {
        return $this->urlBuilder->getUrl(
            $route,
            ['request' => $requestId, 'token' => $token] + $this->storeParams($storeId)
        );
    }

    /**
     * The parameters that build an address for one store view, without a session id
     *
     * @param int $storeId
     * @return array{_scope: int, _nosid: true}
     */
    private function storeParams(int $storeId): array
    {
        return ['_scope' => $storeId, '_nosid' => true];
    }
}
