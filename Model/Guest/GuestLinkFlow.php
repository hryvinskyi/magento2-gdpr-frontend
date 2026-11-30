<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprApi\Api\GuestRequestLookupInterface;
use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\App\HttpRequestInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The three steps of a confirm or cancel link from a guest's e-mail
 *
 * 1. The link itself, a GET with the request and the token: the token is kept in the session and the browser is sent
 *    to the same page without it, which changes nothing. A page whose address held the token would hand it to every
 *    script on the page that records the address, and to the browser's history.
 * 2. That page, a GET with the request only: it names the request the kept token reads and offers one button, a
 *    post to the same address. It changes nothing either, because mail scanners open the links they find.
 * 3. The post: the action runs with the token the session keeps, the session forgets it, and the page tells the
 *    outcome.
 *
 * A request id or a token outside its grammar, a page or a post in a session that keeps no token for the request,
 * a token the store refuses, on the page or on the post, and a request the action can no longer be done for all
 * lead to the page that says the link is not valid any more. No page is shown under an address that carries a token,
 * and none prints it.
 */
class GuestLinkFlow
{
    /**
     * Grammar of a request's public id
     */
    private const REQUEST_ID = '/^[0-9a-f]{32}\z/';

    /**
     * Grammar of an access token
     */
    private const TOKEN = '/^[0-9a-f]{64}\z/';

    /**
     * Layout handle of the page a link that is not valid leads to
     */
    private const NOT_VALID = 'gdpr_guest_link_invalid';

    /**
     * @param RequestInterface $httpRequest
     * @param PendingLinkTokens $tokens
     * @param GuestRequestLookupInterface $lookup
     * @param LinkedRequest $linked
     * @param GuestResponses $responses
     * @param GuestNotices $notices
     */
    public function __construct(
        private readonly RequestInterface $httpRequest,
        private readonly PendingLinkTokens $tokens,
        private readonly GuestRequestLookupInterface $lookup,
        private readonly LinkedRequest $linked,
        private readonly GuestResponses $responses,
        private readonly GuestNotices $notices
    ) {
    }

    /**
     * Answer the current request to one of the action's pages
     *
     * @param GuestLinkActionInterface $action
     * @return ResultInterface
     */
    public function answer(GuestLinkActionInterface $action): ResultInterface
    {
        $requestId = $this->param('request');
        $knownShape = preg_match(self::REQUEST_ID, $requestId) === 1;
        if ($this->httpRequest instanceof HttpRequestInterface && $this->httpRequest->isPost()) {
            return $knownShape ? $this->perform($action, $requestId) : $this->notValid();
        }
        $token = $this->param('token');
        if ($token !== '') {
            return $this->keep($action, $knownShape ? $requestId : null, $token);
        }
        if (!$knownShape) {
            return $this->notValid();
        }

        return $this->offer($action, $requestId);
    }

    /**
     * Name the request the kept token reads and offer the button, or say the link is not valid
     *
     * A token the store refuses is forgotten. A request the action can no longer be done for, such as a confirm
     * link of a request already confirmed, is not offered the button; its token is kept, since it may still cancel
     * the request.
     *
     * @param GuestLinkActionInterface $action
     * @param string $requestId
     * @return ResultInterface
     */
    private function offer(GuestLinkActionInterface $action, string $requestId): ResultInterface
    {
        $token = $this->tokens->token($requestId);
        if ($token === null) {
            return $this->notValid();
        }
        try {
            $request = $this->lookup->byToken($requestId, $token);
        } catch (NoSuchEntityException) {
            $this->tokens->forget($requestId);

            return $this->notValid();
        }
        if (!$action->isOfferedFor($request)) {
            return $this->notValid();
        }
        $this->linked->remember($request);

        return $this->responses->page($action->pageTitle(), $action->pageHandle());
    }

    /**
     * Keep the token of the link and go to the page without it
     *
     * Every address that carries a token is answered with a redirect, so no page is ever shown under it; a token or
     * a request id outside its grammar is not kept, and the page without it then says the link is not valid.
     *
     * @param GuestLinkActionInterface $action
     * @param string|null $requestId Null for an id outside its grammar
     * @param string $token
     * @return ResultInterface
     */
    private function keep(GuestLinkActionInterface $action, ?string $requestId, string $token): ResultInterface
    {
        if ($requestId === null) {
            return $this->responses->redirect($action->route());
        }
        if (preg_match(self::TOKEN, $token) === 1) {
            $this->tokens->hold($requestId, $token);
        }

        return $this->responses->redirect($action->route(), ['request' => $requestId]);
    }

    /**
     * Run the action with the kept token, forget the token and tell the outcome
     *
     * @param GuestLinkActionInterface $action
     * @param string $requestId
     * @return ResultInterface
     */
    private function perform(GuestLinkActionInterface $action, string $requestId): ResultInterface
    {
        $token = $this->tokens->token($requestId);
        if ($token === null) {
            return $this->notValid();
        }
        $this->tokens->forget($requestId);
        try {
            $this->linked->remember($action->perform($requestId, $token));
        } catch (NoSuchEntityException) {
            return $this->notValid();
        }

        return $this->responses->page($action->doneTitle(), $action->doneHandle());
    }

    /**
     * The page that says the link is not valid any more
     *
     * @return ResultInterface
     */
    private function notValid(): ResultInterface
    {
        return $this->responses->page($this->notices->linkNotValidTitle(), self::NOT_VALID);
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
