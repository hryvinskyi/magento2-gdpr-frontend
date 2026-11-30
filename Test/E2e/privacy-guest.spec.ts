/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { randomUUID } from 'node:crypto';
import { evidence, expect, signTestOrderPlacements, TEST_ORDER_TAG } from '@hryvinskyi/magento2-e2e';
import { test } from './gdpr-test';
import { GUEST_WORDING } from './guest-request-page';
import { LONGEST_OUTBOX_WAIT_MS } from './mail-outbox';
import { linkTo } from './mailbox';

// A trace keeps every request header, the proofs of a test order among them.
test.use({ trace: 'off' });

/** The time the checkout and the pages need: the limit the e2e package gives a test. */
const SHOP_FLOW_BUDGET_MS = 90_000;

// The guest's order is a test order the fixture ends after the test. The request the guest confirms would delete
// their data after its waiting time, so the test cancels it through the e-mail's cancel link before it ends.
test('a guest confirms a privacy request through the link in the e-mail', {
    tag: TEST_ORDER_TAG,
}, async ({ page, checkout, guestRequest, mailbox, outbox, testOrders, storefront }) => {
    // The wait for the confirmation e-mail comes on top of the checkout, so the test may last as long as both.
    test.setTimeout(SHOP_FLOW_BUDGET_MS + LONGEST_OUTBOX_WAIT_MS);

    const email = `e2e-gdpr-guest-${randomUUID()}@example.test`;
    const postcode = '90210';

    await checkout.addProduct('sinbad-fitness-tank.html');
    await checkout.shipTo({
        email,
        firstName: 'Privacy',
        lastName: 'Guest',
        street: '1 Test Street',
        city: 'Beverly Hills',
        region: 'California',
        postcode,
        country: 'United States',
        phone: '5555550100',
    });

    const cart = await checkout.maskedCartId();
    testOrders.carts.record(cart);
    const placements = await signTestOrderPlacements(
        page,
        testOrders.placementTerms(cart),
        /\/checkout\/onepage\/success/,
    );

    try {
        await checkout.placeOrder();
        await placements.placedOrder();
    } finally {
        placements.stopWatching();
    }
    const orderNumber = await checkout.orderNumber();

    await storefront.open();
    await guestRequest.openFromFooter();
    await guestRequest.submit({
        orderNumber,
        email,
        verifyBy: 'Billing ZIP/postcode',
        verifyValue: '00000',
        type: 'Delete my data',
    });
    await expect(guestRequest.sentNotice).toBeVisible();

    await guestRequest.openFromFooter();
    await guestRequest.submit({
        orderNumber,
        email,
        verifyBy: 'Billing ZIP/postcode',
        verifyValue: postcode,
        type: 'Delete my data',
    });
    await expect(guestRequest.sentNotice).toBeVisible();

    // The confirmation leaves through the shop's cron job, not inside the request that took the claim.
    const mailWait = await outbox.flush();
    const message = await mailbox.waitFor(email, 'Confirm your data request', mailWait);
    const confirmLink = linkTo(message.html, 'Confirm the request');
    const token = new URL(confirmLink).pathname.split('/').filter(segment => segment !== '').at(-1) ?? '';
    expect(token, 'the e-mailed link carries a token').not.toBe('');

    const landed = await guestRequest.openLink(confirmLink);
    expect(landed.href, 'the browser landed on an address without the token').not.toContain(token);
    await expect(guestRequest.button('Confirm my request')).toBeVisible();
    await expect(page.getByText('Deletion of your data, requested on', { exact: false })).toBeVisible();

    await guestRequest.button('Confirm my request').click();
    await expect(page.getByText(GUEST_WORDING.confirmed, { exact: false })).toBeVisible();
    await expect(page.getByText(/It runs from .+\./)).toBeVisible();
    await evidence('The confirmed request names when it runs', page);

    await guestRequest.openLink(linkTo(message.html, 'Cancel the request'));
    await guestRequest.button('Cancel my request').click();
    await expect(page.getByRole('heading', { name: 'Privacy request cancelled' })).toBeVisible();
});
