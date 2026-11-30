<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Privacy;

use Hryvinskyi\DocumentExport\Api\Download\FileAttachmentFactoryInterface;
use Hryvinskyi\GdprApi\Api\ArchiveAccessInterface;
use Hryvinskyi\GdprFrontend\Model\Guest\GuestResponses;
use Hryvinskyi\GdprFrontend\Model\Privacy\PrivacyAccess;
use Hryvinskyi\GdprFrontend\Model\Privacy\RequestOutcome;
use Hryvinskyi\GdprFrontend\Model\Privacy\SignedInCustomer;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Stream one of the signed-in customer's export archives to them
 *
 * The archive opens only for a request of the session's customer, and the answer is the file itself: no download
 * token is issued, so nothing is left that opens the archive again without the customer's session. A visitor
 * without a session is sent to the login page, and a customer whose account belongs to a store view with the privacy
 * features off finds no such page. A request that is not the customer's, or has no archive to download, sends the
 * customer back to the Privacy Settings page with the one reason the store gives for all of them.
 */
class Download implements HttpPostActionInterface
{
    /**
     * Content type of an export archive
     */
    private const CONTENT_TYPE = 'application/zip';

    /**
     * @param RequestInterface $httpRequest
     * @param PrivacyAccess $access
     * @param SignedInCustomer $customer
     * @param ArchiveAccessInterface $archives
     * @param FileAttachmentFactoryInterface $attachments
     * @param GuestResponses $responses
     * @param RequestOutcome $outcome
     */
    public function __construct(
        private readonly RequestInterface $httpRequest,
        private readonly PrivacyAccess $access,
        private readonly SignedInCustomer $customer,
        private readonly ArchiveAccessInterface $archives,
        private readonly FileAttachmentFactoryInterface $attachments,
        private readonly GuestResponses $responses,
        private readonly RequestOutcome $outcome
    ) {
    }

    /**
     * Stream the archive, or say why it cannot be downloaded
     *
     * @return ResponseInterface|Redirect|Forward
     * @throws FileSystemException When the archive's size cannot be read
     */
    public function execute(): ResponseInterface|Redirect|Forward
    {
        $refusal = $this->access->refusal();
        if ($refusal !== null) {
            return $refusal;
        }
        $requestId = $this->httpRequest->getParam('request_id');
        try {
            $archive = $this->archives->openForCustomer(
                is_string($requestId) ? $requestId : '',
                $this->customer->id()
            );
        } catch (NoSuchEntityException $refused) {
            return $this->outcome->refuse($refused->getMessage());
        }

        return $this->responses->download(
            $this->attachments->create($archive->getPath(), $archive->getDownloadName(), self::CONTENT_TYPE)
        );
    }
}
