<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Export;

use Hryvinskyi\DocumentExport\Api\Download\FileAttachmentFactoryInterface;
use Hryvinskyi\GdprApi\Api\ArchiveAccessInterface;
use Hryvinskyi\GdprFrontend\Model\Guest\GuestResponses;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The download link of an export archive, from the "export ready" e-mail or issued to the signed-in owner
 *
 * The token is the owner's proof, so the link serves whoever opens it, a customer or a guest, signed in or not. A
 * valid token streams the ZIP as a private attachment; any other answer is the page that does not exist, the same
 * for an unknown request, a wrong or expired token and an archive that is gone.
 */
class Download implements HttpGetActionInterface
{
    /**
     * Content type of an export archive
     */
    private const CONTENT_TYPE = 'application/zip';

    /**
     * @param RequestInterface $httpRequest
     * @param ArchiveAccessInterface $archives
     * @param FileAttachmentFactoryInterface $attachments
     * @param GuestResponses $responses
     */
    public function __construct(
        private readonly RequestInterface $httpRequest,
        private readonly ArchiveAccessInterface $archives,
        private readonly FileAttachmentFactoryInterface $attachments,
        private readonly GuestResponses $responses
    ) {
    }

    /**
     * Stream the archive the link opens, or answer that the page does not exist
     *
     * @return ResponseInterface|Page
     * @throws FileSystemException When the archive's size cannot be read
     */
    public function execute(): ResponseInterface|Page
    {
        try {
            $archive = $this->archives->open($this->param('request'), $this->param('token'));
        } catch (NoSuchEntityException) {
            return $this->responses->notFound();
        }

        return $this->responses->download(
            $this->attachments->create($archive->getPath(), $archive->getDownloadName(), self::CONTENT_TYPE)
        );
    }

    /**
     * A route parameter as text
     *
     * @param string $name
     * @return string
     */
    private function param(string $name): string
    {
        $value = $this->httpRequest->getParam($name);

        return is_string($value) ? $value : '';
    }
}
