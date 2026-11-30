/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import { evidence, expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { test } from './gdpr-test';
import { PRIVACY_WORDING } from './privacy-page';

// Each run registers its own customer under a fresh address, so runs never meet. The account is left in the shop
// afterwards: the only request that could remove it is cancelled before it runs.
test('a customer asks for their data and cancels the deletion of their account', {
    tag: MUTATING_TAG,
}, async ({ storefront, signUp, privacy }) => {
    const unique = randomUUID();
    const password = `Gdpr-${unique}-1a`;
    await storefront.open();
    await signUp.register({
        firstName: 'Privacy',
        lastName: 'Tester',
        email: `e2e-gdpr-${unique}@example.test`,
        password,
    });

    await privacy.open();
    await expect(privacy.page.getByText('You have not made any privacy request yet.')).toBeVisible();

    await privacy.requestExport();
    await expect(privacy.notice(PRIVACY_WORDING.exportRequested)).toBeVisible();
    await expect(privacy.row('Copy of your data')).toBeVisible();

    await privacy.requestDeletion(`${password}-wrong`, true);
    await expect(privacy.notice(PRIVACY_WORDING.wrongPassword)).toBeVisible();
    await expect(privacy.row('Account deletion')).toHaveCount(0);

    await privacy.requestDeletion(password, true);
    await expect(privacy.notice(PRIVACY_WORDING.destructiveRequested)).toBeVisible();
    await expect(privacy.row('Account deletion')).toContainText('Scheduled');
    await expect(privacy.row('Account deletion').getByRole('button', { name: 'Cancel' })).toBeVisible();
    await evidence('The deletion waits, with a Cancel button beside it', privacy.page);

    await privacy.cancel('Account deletion');
    await expect(privacy.notice(PRIVACY_WORDING.cancelled)).toBeVisible();
    await expect(privacy.row('Account deletion')).toContainText('Cancelled');
    await expect(privacy.row('Account deletion').getByRole('button', { name: 'Cancel' })).toHaveCount(0);
});
