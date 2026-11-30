<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\GdprFrontend\Test\Integration\Controller;

use Hryvinskyi\GdprApi\Api\ArchiveAccessInterface;
use Hryvinskyi\GdprApi\Api\RequestRunnerInterface;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Accounts;
use Hryvinskyi\GdprFrontend\Test\Integration\Fixture\Container;
use Laminas\Http\Header\HeaderInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\FrontControllerInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The requests a signed-in customer sends from the Privacy Settings page:
 * - an export is requested with one post;
 * - erase and anonymise are requested with the account's password and the confirmation that the customer
 *   understands the consequences; a wrong password or a missing confirmation makes no request and says why;
 * - a locked account makes no request even with its password: the customer is signed out and sent to the login page
 *   with the reason;
 * - a post without a valid form key, or without a signed-in customer, makes no request; a visitor is sent to the
 *   login page;
 * - the customer cancels a scheduled request;
 * - a download streams the archive itself and issues no download link, so nothing is left that opens the archive
 *   without the customer's session.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class PrivacyRequestsTest extends AbstractController
{
    /**
     * @var array{request: string, customer: int}|null The export archive the test made
     */
    private ?array $archive = null;

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        Container::get(Session::class)->logout();
        if ($this->archive !== null) {
            $path = Container::get(ArchiveAccessInterface::class)
                ->openForCustomer($this->archive['request'], $this->archive['customer'])
                ->getPath();
            if (is_file($path)) {
                unlink($path);
            }
            $this->archive = null;
        }
        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testAnExportPostRequestsAnExport(): void
    {
        $customerId = Accounts::create('export.post@example.com');
        $this->signIn($customerId);

        $this->post('gdpr/privacy/export', []);

        $this->assertRedirect(self::stringContains('gdpr/privacy'));
        self::assertSame([['export', 'scheduled']], Accounts::requests($customerId));
        self::assertSame(
            ['We have received your request for a copy of your data. We will e-mail you when it is ready to download.'],
            $this->messages(MessageInterface::TYPE_SUCCESS)
        );
    }

    /**
     * @return void
     */
    public function testAPostWithoutAValidFormKeyMakesNoRequest(): void
    {
        $customerId = Accounts::create('form.key@example.com');
        $this->signIn($customerId);

        $this->post('gdpr/privacy/erase', [
            'form_key' => 'not-the-form-key',
            'type' => 'erase',
            'password' => Accounts::PASSWORD,
            'confirm_consequences' => '1',
        ]);

        self::assertSame([], Accounts::requests($customerId));
        self::assertSame(['Invalid Form Key. Please refresh the page.'], $this->messages(MessageInterface::TYPE_ERROR));
    }

    /**
     * @return void
     */
    public function testAnExportPostWithoutASignedInCustomerGoesToTheLoginPageAndMakesNoRequest(): void
    {
        $customerId = Accounts::create('visitor@example.com');

        $this->post('gdpr/privacy/export', []);

        $this->assertRedirect(self::stringContains('customer/account/login'));
        self::assertSame([], Accounts::requests($customerId));
    }

    /**
     * @return void
     */
    public function testAnErasePostWithAWrongPasswordMakesNoRequestAndSaysThePasswordIsNotCorrect(): void
    {
        $customerId = Accounts::create('wrong.password@example.com');
        $this->signIn($customerId);

        $this->post('gdpr/privacy/erase', [
            'type' => 'erase',
            'password' => 'not-the-password',
            'confirm_consequences' => '1',
        ]);

        $this->assertRedirect(self::stringContains('gdpr/privacy'));
        self::assertSame([], Accounts::requests($customerId));
        self::assertSame(['The password is not correct.'], $this->messages(MessageInterface::TYPE_ERROR));
    }

    /**
     * @return void
     */
    public function testAnErasePostWithoutTheConfirmationMakesNoRequest(): void
    {
        $customerId = Accounts::create('unconfirmed@example.com');
        $this->signIn($customerId);

        $this->post('gdpr/privacy/erase', ['type' => 'erase', 'password' => Accounts::PASSWORD]);

        $this->assertRedirect(self::stringContains('gdpr/privacy'));
        self::assertSame([], Accounts::requests($customerId));
        self::assertSame(
            ['Please confirm that you understand the consequences.'],
            $this->messages(MessageInterface::TYPE_ERROR)
        );
    }

    /**
     * @param string $type
     * @return void
     */
    #[DataProvider('destructiveTypes')]
    public function testADestructivePostWithThePasswordAndTheConfirmationSchedulesItsType(string $type): void
    {
        $customerId = Accounts::create($type . '.post@example.com');
        $this->signIn($customerId);

        $this->post('gdpr/privacy/erase', [
            'type' => $type,
            'password' => Accounts::PASSWORD,
            'confirm_consequences' => '1',
        ]);

        $this->assertRedirect(self::stringContains('gdpr/privacy'));
        self::assertSame([[$type, 'scheduled']], Accounts::requests($customerId));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function destructiveTypes(): array
    {
        return ['erase' => ['erase'], 'anonymise' => ['anonymise']];
    }

    /**
     * @return void
     */
    public function testACancelPostCancelsAScheduledRequest(): void
    {
        $customerId = Accounts::create('cancel.post@example.com');
        $requestId = Accounts::service()->create($customerId, 'erase', Accounts::PASSWORD)->getRequestId();
        $this->signIn($customerId);

        $this->post('gdpr/privacy/cancel', ['request_id' => $requestId]);

        $this->assertRedirect(self::stringContains('gdpr/privacy'));
        self::assertSame([['erase', 'cancelled']], Accounts::requests($customerId));
        self::assertSame(['Your request has been cancelled.'], $this->messages(MessageInterface::TYPE_SUCCESS));
    }

    /**
     * @return void
     */
    public function testALockedAccountIsSignedOutAndSentToTheLoginPageWithTheReasonAndMakesNoRequest(): void
    {
        $customerId = Accounts::create('locked.post@example.com');
        $this->signIn($customerId);
        Accounts::lock($customerId);

        $this->post('gdpr/privacy/erase', [
            'type' => 'erase',
            'password' => Accounts::PASSWORD,
            'confirm_consequences' => '1',
        ]);

        $this->assertRedirect(self::stringContains('customer/account/login'));
        self::assertFalse(Container::get(Session::class)->isLoggedIn());
        self::assertSame([], Accounts::requests($customerId));
        self::assertSame(
            ['This account is locked. Try again later.'],
            $this->messages(MessageInterface::TYPE_ERROR)
        );
    }

    /**
     * @return void
     */
    public function testADownloadPostStreamsTheArchiveAndIssuesNoDownloadLink(): void
    {
        $customerId = Accounts::create('download.post@example.com');
        $requestId = Accounts::service()->create($customerId, 'export')->getRequestId();
        Container::get(RequestRunnerInterface::class)->runNow($requestId);
        $this->archive = ['request' => $requestId, 'customer' => $customerId];
        $this->signIn($customerId);
        $tokensBefore = $this->downloadTokens();

        $response = $this->postForTheAnswer('gdpr/privacy/download', ['request_id' => $requestId]);

        self::assertInstanceOf(HttpResponse::class, $response);
        self::assertSame('application/zip', $this->headerOf($response, 'Content-Type'));
        self::assertStringContainsString('no-store', $this->headerOf($response, 'Cache-Control'));
        ob_start();
        try {
            $response->sendContent();
        } finally {
            $sent = (string)ob_get_clean();
        }
        self::assertStringStartsWith("PK\x03\x04", $sent);
        self::assertSame($tokensBefore, $this->downloadTokens());
    }

    /**
     * Sign a customer in on the storefront session
     *
     * @param int $customerId
     * @return void
     */
    private function signIn(int $customerId): void
    {
        Container::get(Session::class)->loginById($customerId);
    }

    /**
     * Dispatch a storefront post; without a form_key of its own it carries the session's
     *
     * @param string $uri
     * @param array<string, string> $fields
     * @return void
     */
    private function post(string $uri, array $fields): void
    {
        $request = $this->getRequest();
        if (!$request instanceof Http) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }
        $request->setMethod(Http::METHOD_POST);
        $request->setPostValue($fields);
        $this->dispatch($uri);
    }

    /**
     * Route a storefront post with the session's form key through the front controller and return what the action
     * answers
     *
     * A download is a response of its own, which the application would send at once.
     *
     * @param string $uri
     * @param array<string, string> $fields
     * @return mixed
     */
    private function postForTheAnswer(string $uri, array $fields): mixed
    {
        $request = $this->getRequest();
        if (!$request instanceof Http) {
            throw new \LogicException('The storefront request is not an HTTP request.');
        }
        $request->setMethod(Http::METHOD_POST);
        $request->setPostValue($fields + ['form_key' => Container::get(FormKey::class)->getFormKey()]);
        $request->setDispatched(false);
        $request->setRequestUri($uri);

        return Container::get(FrontControllerInterface::class)->dispatch($request);
    }

    /**
     * The number of download tokens the store holds
     *
     * @return int
     */
    private function downloadTokens(): int
    {
        $resource = Container::get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return (int)$connection->fetchOne(
            $connection->select()->from($resource->getTableName('hryvinskyi_gdpr_download_token'), ['COUNT(*)'])
        );
    }

    /**
     * @param HttpResponse $response
     * @param string $name
     * @return string
     */
    private function headerOf(HttpResponse $response, string $name): string
    {
        $header = $response->getHeader($name);

        return $header instanceof HeaderInterface ? $header->getFieldValue() : '';
    }

    /**
     * Texts of the messages of a type the customer is shown next
     *
     * A storefront redirect moves the session's messages into the messages cookie, so both are read.
     *
     * @param string $type
     * @return list<string>
     */
    private function messages(string $type): array
    {
        return array_values(array_map(
            static fn (mixed $message): string => is_scalar($message) || $message instanceof \Stringable
                ? (string)$message
                : '',
            array_merge($this->getSessionMessages($type), $this->getCookieMessages($type))
        ));
    }
}
