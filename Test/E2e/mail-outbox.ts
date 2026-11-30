/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { exec } from 'node:child_process';
import { promisify } from 'node:util';

const execute = promisify(exec);

/** How long the command that runs the shop's mail job may take. */
const COMMAND_TIMEOUT_MS = 120_000;
/** How long a message may still take after the command ran: the job has sent it, the catcher only has to show it. */
const WAIT_AFTER_COMMAND_MS = 30_000;
/** How long a message may take when nothing runs the job: the store's own cron sends it within a few minutes. */
const WAIT_FOR_STORE_CRON_MS = 180_000;

/** The longest a test can spend on the outbox: the command and the catcher's turn, or the store's own cron. */
export const LONGEST_OUTBOX_WAIT_MS = Math.max(COMMAND_TIMEOUT_MS + WAIT_AFTER_COMMAND_MS, WAIT_FOR_STORE_CRON_MS);

/** Reads what a failed command left into the sentence that names it; the command's output is the only clue. */
function describeFailure(command: string, failure: unknown): string {
    const output = typeof failure === 'object' && failure !== null && 'stderr' in failure
        ? String(failure.stderr).trim()
        : '';
    const reason = failure instanceof Error ? failure.message.split('\n')[0] ?? '' : String(failure);

    return `The command "${command}" failed: ${reason}${output === '' ? '' : `\n${output}`}`;
}

/**
 * The queue the shop's confirmation e-mails wait in until its cron job sends them. In an environment with no cron, a
 * command that runs the job (`E2E_CRON_COMMAND`) stands in for it; where none is given, the store's own cron is
 * trusted and a test waits for it.
 */
export class MailOutbox {
    private readonly command: string | undefined;

    /** @param command the shell command that runs the mail job once, or undefined when the store runs its own cron */
    constructor(command: string | undefined) {
        this.command = command === undefined || command.trim() === '' ? undefined : command;
    }

    /**
     * Sends what the queue holds, when a command is given, and returns how long the test may then wait for its
     * message. Fails with the command's own output when the command fails or does not finish in time.
     */
    async flush(): Promise<number> {
        if (this.command === undefined) {
            return WAIT_FOR_STORE_CRON_MS;
        }

        try {
            await execute(this.command, { timeout: COMMAND_TIMEOUT_MS });
        } catch (failure: unknown) {
            throw new Error(describeFailure(this.command, failure));
        }

        return WAIT_AFTER_COMMAND_MS;
    }
}
