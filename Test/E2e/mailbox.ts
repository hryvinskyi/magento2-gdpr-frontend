/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { setTimeout as sleep } from 'node:timers/promises';
import type { APIRequestContext } from '@hryvinskyi/magento2-e2e';

/** How long a test waits for a message before it fails, unless it names another time. */
const DEADLINE_MS = 30_000;
/** How long one call to the mail catcher may take. */
const CALL_TIMEOUT_MS = 5_000;
const POLL_INTERVAL_MS = 500;

/** A message the mail catcher holds. */
export interface CaughtMessage {
    readonly subject: string;
    readonly html: string;
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
    typeof value === 'object' && value !== null && !Array.isArray(value);

/** Reads the catcher's search answer into the ids and subjects it lists; anything else is a contract error. */
export function parseSearchAnswer(raw: unknown): readonly { readonly id: string; readonly subject: string }[] {
    if (!isRecord(raw) || !Array.isArray(raw.messages)) {
        throw new Error(`The mail catcher's search answered something that is not a list: ${JSON.stringify(raw)}`);
    }

    return raw.messages.map((entry: unknown) => {
        if (!isRecord(entry) || typeof entry.ID !== 'string' || typeof entry.Subject !== 'string') {
            throw new Error(`The mail catcher listed something that is not a message: ${JSON.stringify(entry)}`);
        }

        return { id: entry.ID, subject: entry.Subject };
    });
}

/** Reads the catcher's answer for one message into its HTML body. */
export function parseMessageHtml(raw: unknown): string {
    if (!isRecord(raw) || typeof raw.HTML !== 'string') {
        throw new Error(`The mail catcher's message has no HTML body: ${JSON.stringify(raw)}`);
    }

    return raw.HTML;
}

/**
 * The address a message's link with the given text points to. Fails, naming the links the message holds, when it has
 * none with that text.
 */
export function linkTo(html: string, text: string): string {
    const anchors = [...html.matchAll(/<a\s[^>]*href="([^"]+)"[^>]*>([\s\S]*?)<\/a>/gi)];
    const wanted = anchors.find(anchor => anchor[2]?.trim() === text);
    const address = wanted?.[1];

    if (address === undefined) {
        const held = anchors.map(anchor => anchor[2]?.trim() ?? '').join(' | ');

        throw new Error(`The message has no link "${text}"; its links: ${held === '' ? 'none' : held}`);
    }

    return address.replaceAll('&amp;', '&');
}

/**
 * The shop's outgoing mail as the development environment's mail catcher holds it. A test names the address it wrote
 * on a form and waits for what the shop sent there; addresses are unique to a run, so no other run's mail is read.
 */
export class Mailbox {
    private readonly request: APIRequestContext;
    private readonly baseUrl: string;

    /** @param baseUrl the mail catcher's address, without a trailing slash */
    constructor(request: APIRequestContext, baseUrl: string) {
        this.request = request;
        this.baseUrl = baseUrl;
    }

    /**
     * Waits for a message to the address whose subject contains the given words, and returns it. Fails with what
     * was found when none arrives within the deadline.
     *
     * @param deadlineMs how long to wait for the message
     */
    async waitFor(
        address: string,
        subjectContains: string,
        deadlineMs: number = DEADLINE_MS,
    ): Promise<CaughtMessage> {
        const deadline = Date.now() + deadlineMs;
        let seen: readonly string[] = [];

        do {
            const found = await this.search(address);
            seen = found.map(message => message.subject);
            const match = found.find(message => message.subject.includes(subjectContains));

            if (match !== undefined) {
                return { subject: match.subject, html: await this.htmlOf(match.id) };
            }

            await sleep(POLL_INTERVAL_MS);
        } while (Date.now() < deadline);

        throw new Error(
            `No message to ${address} with "${subjectContains}" in its subject arrived in ${deadlineMs / 1000} s. ` +
            `Messages to that address: ${seen.length === 0 ? 'none' : seen.join(' | ')}`,
        );
    }

    private async search(address: string): Promise<readonly { readonly id: string; readonly subject: string }[]> {
        const url = `${this.baseUrl}/api/v1/search?query=${encodeURIComponent(`to:"${address}"`)}`;
        const response = await this.request.get(url, { timeout: CALL_TIMEOUT_MS });

        if (!response.ok()) {
            throw new Error(`The mail catcher's search answered ${response.status()} at ${url}`);
        }

        return parseSearchAnswer(await response.json());
    }

    private async htmlOf(id: string): Promise<string> {
        const url = `${this.baseUrl}/api/v1/message/${encodeURIComponent(id)}`;
        const response = await this.request.get(url, { timeout: CALL_TIMEOUT_MS });

        if (!response.ok()) {
            throw new Error(`The mail catcher's message answered ${response.status()} at ${url}`);
        }

        return parseMessageHtml(await response.json());
    }
}
