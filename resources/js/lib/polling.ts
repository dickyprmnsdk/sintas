import type { ReloadOptions } from '@inertiajs/core';

/** The statuses that mean this session may no longer open the polled page. */
const SESSION_STATUSES = [401, 403, 419];

/**
 * Options for a background poll (`usePoll`), which reloads the URL that is
 * open right now.
 *
 * When the session changes behind the page (another tab signs in as a
 * different role, or the session expires) that URL answers 401/403/419. A poll
 * must not turn this into the full-page error dialog Inertia shows for a
 * failed visit, so errors are swallowed and the poll stops itself for
 * session errors. The next real action of the user is checked by the
 * server as usual.
 */
export function quietPollOptions(
    only: string[],
    stop: () => void,
): ReloadOptions {
    return {
        only,
        onHttpException: (response) => {
            if (SESSION_STATUSES.includes(response.status)) {
                stop();
            }

            return false;
        },
        onNetworkError: () => false,
    };
}
