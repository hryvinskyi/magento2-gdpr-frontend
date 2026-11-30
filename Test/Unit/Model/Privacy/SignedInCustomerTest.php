<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Unit\Model\Privacy;

use Hryvinskyi\GdprFrontend\Model\Privacy\SignedInCustomer;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

/**
 * A visitor without a customer session who opens a Privacy Settings action is sent to the login page and, once
 * signed in, comes back to the Privacy Settings page: an action that only answers a post cannot be opened again
 * after the login.
 */
class SignedInCustomerTest extends TestCase
{
    /**
     * @return void
     */
    public function testAVisitorGoesToTheLoginPageAndComesBackToThePrivacySettingsPage(): void
    {
        $session = $this->createMock(Session::class);
        $session->method('isLoggedIn')->willReturn(false);
        $session->expects(self::once())->method('setBeforeAuthUrl')->with('https://shop.test/gdpr/privacy/');
        $paths = [];
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnCallback(
            function (string $path) use (&$paths, $redirect): Redirect {
                $paths[] = $path;

                return $redirect;
            }
        );
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);
        $urls = $this->createMock(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static fn (?string $route = null): string => 'https://shop.test/' . $route . '/'
        );

        $answer = (new SignedInCustomer($session, $redirects, $urls))->loginRedirect();

        self::assertSame($redirect, $answer);
        self::assertSame(['customer/account/login'], $paths);
    }

    /**
     * Signing a customer out destroys the session, so the page to come back to is written to a session that is alive
     * again, or the visitor lands on the account page after the login instead of on Privacy Settings
     *
     * @return void
     */
    public function testTheReturnPageIsWrittenToASessionStartedAfterTheSignOut(): void
    {
        $steps = [];
        $session = $this->createMock(Session::class);
        $session->method('logout')->willReturnCallback(
            function () use (&$steps, $session): Session {
                $steps[] = 'signed out';

                return $session;
            }
        );
        $session->method('start')->willReturnCallback(
            function () use (&$steps, $session): Session {
                $steps[] = 'session started';

                return $session;
            }
        );
        $session->method('setBeforeAuthUrl')->willReturnCallback(
            function (string $url) use (&$steps, $session): Session {
                $steps[] = 'return page ' . $url;

                return $session;
            }
        );
        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $redirects = $this->createMock(RedirectFactory::class);
        $redirects->method('create')->willReturn($redirect);
        $urls = $this->createMock(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static fn (?string $route = null): string => 'https://shop.test/' . $route . '/'
        );

        (new SignedInCustomer($session, $redirects, $urls))->signOutToLogin();

        self::assertSame(
            ['signed out', 'session started', 'return page https://shop.test/gdpr/privacy/'],
            $steps
        );
    }
}
