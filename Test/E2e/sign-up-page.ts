/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect } from '@hryvinskyi/magento2-e2e';
import type { Page, Storefront } from '@hryvinskyi/magento2-e2e';

/** A customer a test registers: a fresh e-mail address on every call, so runs never meet. */
export interface NewCustomer {
    readonly firstName: string;
    readonly lastName: string;
    readonly email: string;
    readonly password: string;
}

/** The storefront's "Create New Customer Account" form. */
export class SignUpPage {
    readonly page: Page;
    private readonly storefront: Storefront;

    constructor(storefront: Storefront) {
        this.storefront = storefront;
        this.page = storefront.page;
    }

    /** Registers the customer through the form and waits until the storefront shows the account. */
    async register(customer: NewCustomer): Promise<void> {
        await this.storefront.open('customer/account/create/');
        await this.page.getByRole('textbox', { name: /^First Name/ }).fill(customer.firstName);
        await this.page.getByRole('textbox', { name: /^Last Name/ }).fill(customer.lastName);
        await this.page.getByRole('textbox', { name: /^Email\s?\*?$/ }).fill(customer.email);
        await this.page.getByRole('textbox', { name: /^Password\s?\*?$/ }).fill(customer.password);
        await this.page.getByRole('textbox', { name: /^Confirm Password/ }).fill(customer.password);
        await this.page.getByRole('button', { name: 'Create an Account' }).click();

        await expect(this.page.getByText('Thank you for registering')).toBeVisible();
    }
}
