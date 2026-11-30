/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Locator, Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** The sentences the page tells the customer, as the storefront words them. */
export const PRIVACY_WORDING = {
    exportRequested:
        'We have received your request for a copy of your data. We will e-mail you when it is ready to download.',
    destructiveRequested:
        'We have received your request. It runs after the waiting time, and you can cancel it here until then.',
    cancelled: 'Your request has been cancelled.',
    wrongPassword: 'The password is not correct.',
} as const;

/** The kinds of request the page lists, by the words of its "Request" column. */
export type RequestKind = 'Copy of your data' | 'Account deletion' | 'Account anonymisation';

/** My Account › Privacy Settings: the signed-in customer's requests and the forms that make new ones. */
export class PrivacyPage {
    readonly page: Page;

    constructor(storefront: Storefront) {
        this.page = storefront.page;
    }

    /** Goes from the My Account page, where signing up leaves the customer, to Privacy Settings through its navigation. */
    async open(): Promise<void> {
        await expect(this.page.getByRole('heading', { name: 'My Account', level: 1 })).toBeVisible();
        await this.page.getByRole('link', { name: 'Privacy Settings' }).click();
        await expect(this.page.getByRole('heading', { name: 'Privacy Settings' }).first()).toBeVisible();
    }

    /** The notices a request or a refusal leaves at the top of the page. */
    notice(text: string): Locator {
        return this.page.getByText(text, { exact: true });
    }

    /** The row of the requests table for one kind of request. */
    row(kind: RequestKind): Locator {
        return this.page.getByRole('row').filter({ hasText: kind });
    }

    /** Asks for a copy of the customer's data. */
    async requestExport(): Promise<void> {
        await this.page.getByRole('button', { name: 'Request a copy of my data' }).click();
    }

    /** Sends the "Delete my account" form with the given password and, when asked, the consequences box ticked. */
    async requestDeletion(password: string, understands: boolean): Promise<void> {
        const form = this.page.locator('form').filter({
            has: this.page.getByRole('button', { name: 'Delete my account' }),
        });

        await form.getByLabel('Your password').fill(password);
        await form.getByRole('checkbox').setChecked(understands);
        await form.getByRole('button', { name: 'Delete my account' }).click();
    }

    /** Cancels the waiting request of this kind from its row. */
    async cancel(kind: RequestKind): Promise<void> {
        await this.row(kind).getByRole('button', { name: 'Cancel' }).click();
    }
}
