<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Privacy;

use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\UrlInterface;

/**
 * The customer every Privacy Settings action works for: the one signed in on the storefront session, and no other
 *
 * A visitor without a customer session is sent to the login page before an action runs anything. Once signed in,
 * the visitor comes back to the Privacy Settings page, because an action that only answers a post cannot be opened
 * again after the login.
 */
class SignedInCustomer
{
    /**
     * Route of the Privacy Settings page
     */
    private const PRIVACY_PAGE = 'gdpr/privacy';

    /**
     * Route of the storefront login page
     */
    private const LOGIN_PAGE = 'customer/account/login';

    /**
     * @param Session $session
     * @param RedirectFactory $redirects
     * @param UrlInterface $urls
     */
    public function __construct(
        private readonly Session $session,
        private readonly RedirectFactory $redirects,
        private readonly UrlInterface $urls
    ) {
    }

    /**
     * Get the way to the login page for a visitor without a customer session
     *
     * @return Redirect|null Null when a customer is signed in
     */
    public function loginRedirect(): ?Redirect
    {
        if ($this->session->isLoggedIn()) {
            return null;
        }
        $this->session->setBeforeAuthUrl($this->urls->getUrl(self::PRIVACY_PAGE));

        return $this->redirects->create()->setPath(self::LOGIN_PAGE);
    }

    /**
     * Sign the customer out and get the way to the login page, which leads back to the Privacy Settings page
     *
     * Signing out destroys the session, so the session is started again before the page to come back to is written:
     * a value written to the destroyed one is never saved.
     *
     * @return Redirect
     */
    public function signOutToLogin(): Redirect
    {
        $this->session->logout();
        $this->session->start();
        $this->session->setBeforeAuthUrl($this->urls->getUrl(self::PRIVACY_PAGE));

        return $this->redirects->create()->setPath(self::LOGIN_PAGE);
    }

    /**
     * Get the id of the signed-in customer
     *
     * @return int
     */
    public function id(): int
    {
        return (int)$this->session->getCustomerId();
    }
}
