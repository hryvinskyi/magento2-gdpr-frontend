/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** What a guest writes on the request form. */
export interface GuestClaim {
    readonly orderNumber: string;
    readonly email: string;
    readonly verifyBy: 'Billing last name' | 'Billing ZIP/postcode';
    readonly verifyValue: string;
    readonly type: 'A copy of my data' | 'Delete my data' | 'Anonymise my data';
}

/** The sentences the guest pages tell, as the storefront words them. */
export const GUEST_WORDING = {
    sent: 'If the details match an order, we will send you an e-mail with a link to confirm your request within a few minutes.',
    confirmed: 'Your request is confirmed.',
} as const;

/** The guest's privacy request: the footer link, the form, the page every claim leads to, and the e-mail's links. */
export class GuestRequestPage {
    readonly page: Page;

    constructor(storefront: Storefront) {
        this.page = storefront.page;
    }

    /** Opens the form through the footer's "Privacy requests" link, as a visitor does. */
    async openFromFooter(): Promise<void> {
        await this.page.getByRole('contentinfo').getByRole('link', { name: 'Privacy requests' }).click();
        await expect(this.page.getByRole('heading', { name: 'Privacy requests' })).toBeVisible();
    }

    /** Fills the form with the claim and sends it. */
    async submit(claim: GuestClaim): Promise<void> {
        await this.page.getByLabel('Order number').fill(claim.orderNumber);
        await this.page.getByLabel('E-mail address of the order').fill(claim.email);
        await this.page.getByLabel('Verify with').selectOption({ label: claim.verifyBy });
        await this.page.getByLabel('Billing last name or ZIP/postcode').fill(claim.verifyValue);
        await this.page.getByRole('radio', { name: claim.type }).check();
        await this.page.getByRole('button', { name: 'Send request' }).click();
    }

    /** The page every claim leads to, whether or not it matches an order. */
    get sentNotice(): Locator {
        return this.page.getByText(GUEST_WORDING.sent, { exact: true });
    }

    /** Opens an e-mailed link and returns the address the browser landed on. */
    async openLink(address: string): Promise<URL> {
        await this.page.goto(address);

        return new URL(this.page.url());
    }

    /** The button of a confirm or cancel page. */
    button(name: 'Confirm my request' | 'Cancel my request'): Locator {
        return this.page.getByRole('button', { name });
    }
}
