/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { test as base } from '@hryvinskyi/magento2-e2e';
import { GuestCheckout } from './guest-checkout';
import { GuestRequestPage } from './guest-request-page';
import { MailOutbox } from './mail-outbox';
import { Mailbox } from './mailbox';
import { PrivacyPage } from './privacy-page';
import { SignUpPage } from './sign-up-page';

/** The port the development environment's mail catcher answers on, beside the shop's own address. */
const MAIL_CATCHER_PORT = '8026';

interface GdprFixtures {
    /** The checkout, walked as a guest. */
    checkout: GuestCheckout;
    /** The "Create New Customer Account" form. */
    signUp: SignUpPage;
    /** My Account › Privacy Settings. */
    privacy: PrivacyPage;
    /** The guest's privacy request pages. */
    guestRequest: GuestRequestPage;
    /**
     * The shop's outgoing mail in the development environment's mail catcher, read from the shop's own host on its
     * port; `E2E_MAILBOX_URL` names another address.
     */
    mailbox: Mailbox;
    /**
     * The queue the shop's confirmation e-mails wait in. `E2E_CRON_COMMAND` names the shell command that runs the
     * shop's job once (for a ddev project, `ddev exec bin/magento cron:run --group=hryvinskyi_gdpr`); with it unset
     * the shop's own cron is trusted.
     */
    outbox: MailOutbox;
}

/** The package's `test`, with the pages and the mailbox a test of the privacy flows works with. */
export const test = base.extend<GdprFixtures>({
    checkout: async ({ storefront }, use) => {
        await use(new GuestCheckout(storefront));
    },
    signUp: async ({ storefront }, use) => {
        await use(new SignUpPage(storefront));
    },
    privacy: async ({ storefront }, use) => {
        await use(new PrivacyPage(storefront));
    },
    guestRequest: async ({ storefront }, use) => {
        await use(new GuestRequestPage(storefront));
    },
    mailbox: async ({ request, environment, storefront }, use) => {
        const named = environment.variable('E2E_MAILBOX_URL');
        const shop = new URL(storefront.baseUrl);

        await use(new Mailbox(request, named ?? `${shop.protocol}//${shop.hostname}:${MAIL_CATCHER_PORT}`));
    },
    outbox: async ({ environment }, use) => {
        await use(new MailOutbox(environment.variable('E2E_CRON_COMMAND')));
    },
});
