<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\ViewModel;

use Hryvinskyi\GdprApi\Api\CustomerRequestManagementInterface;
use Hryvinskyi\GdprApi\Api\Data\RequestInterface;
use Hryvinskyi\GdprApi\Api\Data\RequestStatus;
use Hryvinskyi\GdprApi\Api\Data\RequestType;
use Hryvinskyi\GdprApi\Api\RequestTimingsInterface;
use Hryvinskyi\GdprFrontend\Model\Format\StoreMoments;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the signed-in customer's Privacy Settings page shows
 *
 * - The customer's requests, newest first, each with its type and status in words, the moments it was made, may
 *   run and loses its archive in the store's timezone, the date by which the store must respond as that calendar
 *   date, and whether it can still be cancelled or downloaded.
 * - A new request of a kind is offered only while the customer has no open request of that kind: one export, and
 *   one destructive request whichever of erase and anonymise it is. The service refuses a second one all the same;
 *   the page only does not offer it.
 * - In place of the form, where the open request of the kind stands. An export is being prepared until its run
 *   fails. A destructive request can be cancelled while it waits for its confirmation or its run, is only named
 *   while it runs, and once its run failed it is told as not completed, the store having been told: the customer
 *   cannot cancel a failed request.
 * - The waiting time of a destructive request, for the warning before it is sent: the delay a request of the
 *   account's website gets, as the store schedules it.
 *
 * The page is private to one customer and is never cached, so the requests are read once per page.
 */
class PrivacySettings implements ArgumentInterface
{
    /**
     * The customer's requests, once read
     *
     * @var list<RequestInterface>|null
     */
    private ?array $requests = null;

    /**
     * @param CustomerRequestManagementInterface $customerRequests
     * @param Session $session
     * @param StoreMoments $moments
     * @param RequestTimingsInterface $timings
     * @param CustomerRepositoryInterface $accounts
     */
    public function __construct(
        private readonly CustomerRequestManagementInterface $customerRequests,
        private readonly Session $session,
        private readonly StoreMoments $moments,
        private readonly RequestTimingsInterface $timings,
        private readonly CustomerRepositoryInterface $accounts
    ) {
    }

    /**
     * Get the customer's requests as the page lists them, newest first
     *
     * @return list<array{
     *     id: string,
     *     type: string,
     *     status: string,
     *     requestedAt: string,
     *     respondBy: string,
     *     executeAfter: string|null,
     *     archiveExpiresAt: string|null,
     *     cancellable: bool,
     *     downloadable: bool
     * }>
     */
    public function getRows(): array
    {
        return array_map(
            fn (RequestInterface $request): array => [
                'id' => $request->getRequestId(),
                'type' => (string)$this->typeLabel($request->getType()),
                'status' => (string)$this->statusLabel($request->getStatus()),
                'requestedAt' => $this->moments->moment($request->getRequestedAt()),
                'respondBy' => $this->moments->calendarDate($request->getRespondBy()),
                'executeAfter' => $this->optionalMoment($request->getExecuteAfter()),
                'archiveExpiresAt' => $this->optionalMoment($request->getArchiveExpiresAt()),
                'cancellable' => $request->isCancellable(),
                'downloadable' => $request->isArchiveAvailable(),
            ],
            $this->requests()
        );
    }

    /**
     * Check whether the page offers a new export now
     *
     * @return bool
     */
    public function isExportAllowed(): bool
    {
        return $this->openRequest(false) === null;
    }

    /**
     * Check whether the page offers a new erase or anonymise now
     *
     * @return bool
     */
    public function isDestructiveAllowed(): bool
    {
        return $this->openRequest(true) === null;
    }

    /**
     * Get where the customer's open export stands, told in place of the export form
     *
     * @return string|null Null while no export is open
     */
    public function getExportNotice(): ?string
    {
        $open = $this->openRequest(false);
        if ($open === null) {
            return null;
        }

        return (string)($this->hasFailed($open)
            ? __('We could not complete your request for a copy of your data. The store has been told.')
            : __('A copy of your data is being prepared. You can request a new one when it is done.'));
    }

    /**
     * Get where the customer's open erase or anonymise stands, told in place of their forms
     *
     * @return string|null Null while no erase or anonymise is open
     */
    public function getDestructiveNotice(): ?string
    {
        $open = $this->openRequest(true);
        if ($open === null) {
            return null;
        }
        $sentences = [(string)__('You already have a request to delete or anonymise your account.')];
        if ($open->isCancellable()) {
            $sentences[] = (string)__('You can cancel it while it waits.');
        }
        if ($this->hasFailed($open)) {
            $sentences[] = (string)__('It could not be completed. The store has been told.');
        }

        return implode(' ', $sentences);
    }

    /**
     * Get the minutes an erase or an anonymise waits before it runs, as the account's website schedules it
     *
     * @return int
     * @throws NoSuchEntityException When the signed-in customer's account does not exist
     * @throws LocalizedException When the account cannot be read
     */
    public function getDestructiveDelayMinutes(): int
    {
        $websiteId = (int)$this->accounts->getById($this->customerId())->getWebsiteId();

        return $this->timings->destructiveDelayMinutes($websiteId);
    }

    /**
     * The customer's open request of the destructive kind, or of the export kind, newest first
     *
     * @param bool $destructive
     * @return RequestInterface|null
     */
    private function openRequest(bool $destructive): ?RequestInterface
    {
        foreach ($this->requests() as $request) {
            $type = RequestType::tryFrom($request->getType());
            $status = RequestStatus::tryFrom($request->getStatus());
            if ($type !== null && $status !== null && $type->isDestructive() === $destructive && $status->isOpen()) {
                return $request;
            }
        }

        return null;
    }

    /**
     * Check whether a request's last run failed
     *
     * @param RequestInterface $request
     * @return bool
     */
    private function hasFailed(RequestInterface $request): bool
    {
        return RequestStatus::tryFrom($request->getStatus()) === RequestStatus::Failed;
    }

    /**
     * The signed-in customer's requests, read once
     *
     * @return list<RequestInterface>
     */
    private function requests(): array
    {
        return $this->requests ??= array_values(
            $this->customerRequests->getList($this->customerId())
        );
    }

    /**
     * The type of a request in words
     *
     * @param string $type
     * @return Phrase|string
     */
    private function typeLabel(string $type): Phrase|string
    {
        return match (RequestType::tryFrom($type)) {
            RequestType::Export => __('Copy of your data'),
            RequestType::Erase => __('Account deletion'),
            RequestType::Anonymise => __('Account anonymisation'),
            null => $type,
        };
    }

    /**
     * The status of a request in words
     *
     * @param string $status
     * @return Phrase|string
     */
    private function statusLabel(string $status): Phrase|string
    {
        return match (RequestStatus::tryFrom($status)) {
            RequestStatus::PendingConfirmation => __('Waiting for confirmation'),
            RequestStatus::Scheduled => __('Scheduled'),
            RequestStatus::Running => __('In progress'),
            RequestStatus::Completed => __('Completed'),
            RequestStatus::Failed => __('Failed'),
            RequestStatus::Cancelled => __('Cancelled'),
            RequestStatus::Expired => __('Expired'),
            null => $status,
        };
    }

    /**
     * An optional moment stored in UTC, told in the store's timezone and locale
     *
     * @param string|null $utc
     * @return string|null
     */
    private function optionalMoment(?string $utc): ?string
    {
        return $utc === null ? null : $this->moments->moment($utc);
    }

    /**
     * The id of the signed-in customer
     *
     * @return int
     */
    private function customerId(): int
    {
        return (int)$this->session->getCustomerId();
    }
}
