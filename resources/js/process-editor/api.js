export function createClient(endpoints, csrfToken, initialRevisionId) {
    let revisionId = initialRevisionId;
    let chain = Promise.resolve();
    let pendingText = null;
    let textQueued = false;
    let lastState = null;

    function enqueue(job) {
        const run = chain.then(job, job);
        chain = run.then(() => undefined, () => undefined);

        return run;
    }

    let layoutTimer = null;
    let layoutDraft = null;
    let layoutDirty = false;

    function layoutBody(positions) {
        return JSON.stringify({ positions, base_revision_id: revisionId });
    }

    async function send(url, body, { empty = false, keepalive = false } = {}) {
        const delays = [1000, 2000, 5000, 10000];
        let attempt = 0;

        while (true) {
            try {
                const response = await fetch(url, {
                    method: url === endpoints.undo || url === endpoints.redo || url === endpoints.reset ? 'POST' : 'PUT',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ ...body, base_revision_id: revisionId }),
                    keepalive,
                });

                if (response.status === 409) {
                    throw { kind: 'stale' };
                }

                if (response.status === 401 || response.status === 419) {
                    throw { kind: 'session', retry: () => send(url, body, { empty }) };
                }

                if (response.status === 422) {
                    const payload = await response.json();
                    throw { kind: 'invalid', message: payload.message };
                }

                if (!response.ok) {
                    throw { kind: 'offline' };
                }

                if (empty || response.status === 204) {
                    return null;
                }

                const state = await response.json();
                revisionId = state.revision.id;
                lastState = state;

                return state;
            } catch (error) {
                if (error?.kind === 'offline' || error instanceof TypeError) {
                    const wait = delays[Math.min(attempt, delays.length - 1)];
                    attempt += 1;
                    await new Promise((resolve) => setTimeout(resolve, wait));
                    continue;
                }

                throw error;
            }
        }
    }

    return {
        saveContent(content) {
            pendingText = content;

            if (textQueued) {
                return chain;
            }

            textQueued = true;

            return enqueue(async () => {
                textQueued = false;
                const latest = pendingText;
                pendingText = null;

                if (latest === null) {
                    return lastState;
                }

                return send(endpoints.workingCopy, { content: latest });
            });
        },
        saveDocument(document) {
            const text = pendingText;
            pendingText = null;

            return enqueue(async () => {
                if (text !== null) {
                    await send(endpoints.workingCopy, { content: text });
                }

                return send(endpoints.workingCopy, { document });
            });
        },
        undo() {
            return enqueue(() => send(endpoints.undo, {}));
        },
        redo() {
            return enqueue(() => send(endpoints.redo, {}));
        },
        reset() {
            return enqueue(() => send(endpoints.reset, {}));
        },
        queueLayout(positions) {
            layoutDraft = positions;
            layoutDirty = true;
            clearTimeout(layoutTimer);
            layoutTimer = setTimeout(() => {
                layoutDirty = false;
                enqueue(() => send(endpoints.layout, { positions: layoutDraft }, { empty: true })).catch(() => undefined);
            }, 20000);
        },
        takeLayout() {
            clearTimeout(layoutTimer);

            if (!layoutDirty) {
                return undefined;
            }

            layoutDirty = false;

            return layoutDraft;
        },
        flushDocument(document) {
            fetch(endpoints.workingCopy, {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ document, base_revision_id: revisionId }),
                keepalive: true,
            });
        },
        flushLayout() {
            clearTimeout(layoutTimer);

            if (!layoutDirty) {
                return;
            }

            layoutDirty = false;
            fetch(endpoints.layout, {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: layoutBody(layoutDraft),
                keepalive: true,
            });
        },
        saveLayout(positions) {
            clearTimeout(layoutTimer);
            layoutDraft = positions;
            layoutDirty = false;

            return enqueue(() => send(endpoints.layout, { positions }, { empty: true }));
        },
    };
}
