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
 * The access tokens a guest's browser session has opened confirm or cancel links with, one per request
 *
 * A link from an e-mail carries the request and its token. The token is kept here and the browser goes on to an
 * address without it, so it never stands in the address of a page that scripts can read, that the browser keeps in
 * its history, or that a page names to the next one. The page's post then takes the token from here.
 */
class PendingLinkTokens
{
    /**
     * Session key of the tokens, by request id
     */
    private const KEY = 'pending_link_tokens';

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
     * Keep the token a link carries for its request, in place of one kept before
     *
     * @param string $requestId
     * @param string $token
     * @return void
     */
    public function hold(string $requestId, string $token): void
    {
        $this->storage->setData(self::KEY, [$requestId => $token] + $this->all());
    }

    /**
     * The token kept for a request
     *
     * @param string $requestId
     * @return string|null Null when the session keeps none for it
     */
    public function token(string $requestId): ?string
    {
        return $this->all()[$requestId] ?? null;
    }

    /**
     * Forget the token kept for a request
     *
     * @param string $requestId
     * @return void
     */
    public function forget(string $requestId): void
    {
        $tokens = $this->all();
        unset($tokens[$requestId]);
        $this->storage->setData(self::KEY, $tokens);
    }

    /**
     * Every token kept, by request id
     *
     * @return array<string, string>
     */
    private function all(): array
    {
        $tokens = $this->session->getData(self::KEY);

        if (!is_array($tokens)) {
            return [];
        }

        return array_filter(
            $tokens,
            static fn (mixed $token, mixed $requestId): bool => is_string($requestId) && is_string($token),
            ARRAY_FILTER_USE_BOTH
        );
    }
}
