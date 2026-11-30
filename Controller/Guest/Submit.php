<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Controller\Guest;

use Hryvinskyi\GdprFrontend\Model\Config\PrivacyFeatures;
use Hryvinskyi\GdprFrontend\Model\Guest\ClaimForm;
use Hryvinskyi\GdprFrontend\Model\Guest\ClaimSubmission;
use Hryvinskyi\GdprFrontend\Model\Guest\GuestResponses;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The post of the guest request form: a claim on an order, and the type of request
 *
 * A store view without the guest form answers it as a page that does not exist, as it answers the form.
 */
class Submit implements HttpPostActionInterface
{
    /**
     * @param PrivacyFeatures $features
     * @param StoreManagerInterface $stores
     * @param ClaimForm $form
     * @param ClaimSubmission $submission
     * @param GuestResponses $responses
     */
    public function __construct(
        private readonly PrivacyFeatures $features,
        private readonly StoreManagerInterface $stores,
        private readonly ClaimForm $form,
        private readonly ClaimSubmission $submission,
        private readonly GuestResponses $responses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect|Page
    {
        if (!$this->features->isGuestFlowEnabled((int)$this->stores->getStore()->getId())) {
            return $this->responses->notFound();
        }

        return $this->submission->submit($this->form->claim(), $this->form->type());
    }
}
