<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Model\Guest;

use Hryvinskyi\GdprFrontend\Model\Notices\GuestNotices;
use Magento\Framework\App\Response\HttpInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Phrase;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;

/**
 * The answers of the guest request pages and of the archive downloads
 *
 * Every page, redirect, download and page-not-found answer asks search engines neither to index it nor to follow its
 * links, and has the browser send no `Referer` to wherever it leads: the confirm, cancel and download links carry a
 * token, and an address that once held one is told to nobody. No browser, proxy or full-page cache keeps any of them:
 * the front controller marks every answer `no-store`, and the layouts of the pages hold only blocks that are not
 * cacheable, so the page cache never turns that into a public answer. The page-not-found answer is a page of this
 * kind too, rather than the store's own, which the page cache would keep under an address that carries a token.
 */
class GuestResponses
{
    /**
     * HTTP status of the page-not-found answer
     */
    private const NOT_FOUND = 404;

    /**
     * Layout handle every storefront page is built from
     */
    private const STOREFRONT_HANDLE = 'default';

    /**
     * Layout handle of the page-not-found answer
     */
    private const NOT_FOUND_HANDLE = 'gdpr_guest_not_found';

    /**
     * Search engines neither index the answer nor follow its links
     */
    private const ROBOTS = 'noindex, nofollow';

    /**
     * The browser sends no `Referer` from the answer
     */
    private const REFERRER_POLICY = 'no-referrer';

    /**
     * @param PageFactory $pages
     * @param RedirectFactory $redirects
     * @param GuestNotices $notices
     */
    public function __construct(
        private readonly PageFactory $pages,
        private readonly RedirectFactory $redirects,
        private readonly GuestNotices $notices
    ) {
    }

    /**
     * A page of the action's layout, with one more layout handle when given
     *
     * @param Phrase $title
     * @param string|null $handle
     * @return Page
     */
    public function page(Phrase $title, ?string $handle = null): Page
    {
        $page = $this->pages->create();
        if ($handle !== null) {
            $page->addHandle($handle);
        }

        return $this->titled($page, $title);
    }

    /**
     * A redirect to a storefront route
     *
     * @param string $path
     * @param array<string,string> $params Route parameters
     * @return Redirect
     */
    public function redirect(string $path, array $params = []): Redirect
    {
        return $this->withGuestHeaders($this->redirects->create()->setPath($path, $params + ['_nosid' => true]));
    }

    /**
     * The page-not-found answer, with the status the store answers an unknown page with
     *
     * It is built from the storefront's common layout and its own, never from the layout of the action that answers
     * it, so it shows nothing of the page the address would have led to.
     *
     * @return Page
     */
    public function notFound(): Page
    {
        $page = $this->pages->create(true);
        $page->addHandle([self::STOREFRONT_HANDLE, self::NOT_FOUND_HANDLE]);
        $page->setHttpResponseCode(self::NOT_FOUND);

        return $this->titled($page, $this->notices->notFoundTitle());
    }

    /**
     * A download, with the headers of the guest answers added to its own
     *
     * @param ResponseInterface $download
     * @return ResponseInterface
     */
    public function download(ResponseInterface $download): ResponseInterface
    {
        if ($download instanceof HttpInterface) {
            $download->setHeader('X-Robots-Tag', self::ROBOTS, true);
            $download->setHeader('Referrer-Policy', self::REFERRER_POLICY, true);
        }

        return $download;
    }

    /**
     * Give a page its title and the headers of the guest answers
     *
     * @param Page $page
     * @param Phrase $title
     * @return Page
     */
    private function titled(Page $page, Phrase $title): Page
    {
        $page->getConfig()->getTitle()->set((string)$title);

        return $this->withGuestHeaders($page);
    }

    /**
     * Add the headers of the guest answers to a result
     *
     * @template T of ResultInterface
     * @param T $result
     * @return T
     */
    private function withGuestHeaders(ResultInterface $result): ResultInterface
    {
        $result->setHeader('X-Robots-Tag', self::ROBOTS, true);
        $result->setHeader('Referrer-Policy', self::REFERRER_POLICY, true);

        return $result;
    }
}
