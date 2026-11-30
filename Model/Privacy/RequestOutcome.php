<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Privacy;

use Hryvinskyi\GdprApi\Api\Exception\AccountLockedException;
use Hryvinskyi\GdprFrontend\Model\Notices\PrivacyNotices;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Exception\InvalidEmailOrPasswordException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Phrase;
use Psr\Log\LoggerInterface;

/**
 * What the customer sees after an action of the Privacy Settings page: a message, and the page they go to
 *
 * - A wrong password is told as such, in one sentence of this page.
 * - An account locked after too many wrong passwords is signed out and sent to the login page with the reason, so
 *   the session of a locked account does not go on acting for it.
 * - A refusal that carries a reason meant for the shopper (an open request of the same kind, a request that can no
 *   longer be cancelled, a store with the privacy features off) shows that reason.
 * - Any other failure shows one generic sentence. The log records the exception's class and code only: its message
 *   can hold the shopper's data, so it is neither shown nor logged.
 * - The customer then goes to the address the action gives, or back to the Privacy Settings page.
 */
class RequestOutcome
{
    /**
     * Route of the Privacy Settings page
     */
    private const PRIVACY_PAGE = 'gdpr/privacy';

    /**
     * @param ManagerInterface $messages
     * @param RedirectFactory $redirects
     * @param LoggerInterface $logger
     * @param PrivacyNotices $notices
     * @param SignedInCustomer $customer
     */
    public function __construct(
        private readonly ManagerInterface $messages,
        private readonly RedirectFactory $redirects,
        private readonly LoggerInterface $logger,
        private readonly PrivacyNotices $notices,
        private readonly SignedInCustomer $customer
    ) {
    }

    /**
     * Run an action, tell the customer how it went and send them on
     *
     * @param \Closure $action Returns the address to go to, or null for the Privacy Settings page
     * @param Phrase|null $success Told when the action succeeds; null tells nothing
     * @return Redirect
     * @phpstan-param \Closure(): (string|null) $action
     */
    public function redirectAfter(\Closure $action, ?Phrase $success): Redirect
    {
        try {
            $address = $action();
        } catch (InvalidEmailOrPasswordException) {
            return $this->refuse($this->notices->wrongPassword());
        } catch (AccountLockedException $locked) {
            $login = $this->customer->signOutToLogin();
            $this->messages->addErrorMessage($locked->getMessage());

            return $login;
        } catch (LocalizedException $refusal) {
            return $this->refuse($refusal->getMessage());
        } catch (\Throwable $failure) {
            $this->logger->error('A privacy request from the storefront failed.', [
                'exception' => get_class($failure),
                'code' => $failure->getCode(),
            ]);

            return $this->refuse($this->notices->unexpectedError());
        }

        if ($success !== null) {
            $this->messages->addSuccessMessage((string)$success);
        }

        return $address === null ? $this->backToPrivacyPage() : $this->redirects->create()->setUrl($address);
    }

    /**
     * Tell the customer why nothing was done and send them back to the Privacy Settings page
     *
     * @param Phrase|string $reason
     * @return Redirect
     */
    public function refuse(Phrase|string $reason): Redirect
    {
        $this->messages->addErrorMessage((string)$reason);

        return $this->backToPrivacyPage();
    }

    /**
     * Send the customer back to the Privacy Settings page
     *
     * @return Redirect
     */
    private function backToPrivacyPage(): Redirect
    {
        return $this->redirects->create()->setPath(self::PRIVACY_PAGE);
    }
}
