<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprApi\Api\Data\GuestClaimInterface;
use Hryvinskyi\GdprApi\Api\Exception\InvalidRequestException;
use Hryvinskyi\GdprApi\Api\Exception\TooManyAttemptsException;
use Hryvinskyi\GdprApi\Api\GuestRequestManagementInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Send a guest's claim to the store and say where the guest goes next
 *
 * - A claim refused as incomplete or malformed goes back to the form with the reason; the form shows the order
 *   number and the e-mail address again.
 * - A claim over the rate limit goes back to the form with when to try again. It is the one answer that differs,
 *   and it differs for every claim alike.
 * - Every other claim leads to one page, whether or not it matches an order, so the answer tells nobody which orders
 *   and addresses exist. That holds for a claim the store fails on for a reason it does not tell, too: an error
 *   would show the claim reached the steps only a matching claim takes. The log records the failure's class and
 *   code only, since its message can hold the shopper's data.
 */
class ClaimSubmission
{
    /**
     * Route of the guest form
     */
    private const FORM = 'gdpr/guest';

    /**
     * Route of the page every claim the store does not refuse leads to
     */
    private const SENT = 'gdpr/guest/sent';

    /**
     * @param GuestRequestManagementInterface $guestRequests
     * @param ClaimFormData $formData
     * @param ManagerInterface $messages
     * @param GuestResponses $responses
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly GuestRequestManagementInterface $guestRequests,
        private readonly ClaimFormData $formData,
        private readonly ManagerInterface $messages,
        private readonly GuestResponses $responses,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Submit a claim for a request of a type in the current store view
     *
     * @param GuestClaimInterface $claim
     * @param string $type
     * @return Redirect
     */
    public function submit(GuestClaimInterface $claim, string $type): Redirect
    {
        try {
            $this->guestRequests->submit($claim, $type);
        } catch (InvalidRequestException $refusal) {
            $this->formData->keep($claim->getOrderNumber(), $claim->getEmail());

            return $this->backToTheForm($refusal);
        } catch (TooManyAttemptsException $refusal) {
            return $this->backToTheForm($refusal);
        } catch (\Throwable $failure) {
            $this->logger->error('A guest privacy request from the storefront failed.', [
                'exception' => get_class($failure),
                'code' => $failure->getCode(),
            ]);
        }

        return $this->responses->redirect(self::SENT);
    }

    /**
     * Tell the guest why the claim was refused and send them back to the form
     *
     * @param InvalidRequestException|TooManyAttemptsException $refusal A refusal whose message is meant for the
     *     shopper
     * @return Redirect
     */
    private function backToTheForm(InvalidRequestException|TooManyAttemptsException $refusal): Redirect
    {
        $this->messages->addErrorMessage($refusal->getMessage());

        return $this->responses->redirect(self::FORM);
    }
}
