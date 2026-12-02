import { useEffect, useRef, useState } from 'react';
import CodeMirror from '@uiw/react-codemirror';
import { yaml } from '@codemirror/lang-yaml';
import { json } from '@codemirror/lang-json';
import { lintGutter, linter } from '@codemirror/lint';
import { createClient } from './api';
import { addStep, connectStep, deleteStep, updateProcess } from './documentOps';
import { Toolbar } from './Toolbar';
import { Diagram } from './Diagram';
import { StepPanel } from './StepPanel';
import { SettingsPanel } from './SettingsPanel';
import { ErrorList } from './ErrorList';

export function Editor({ initialState, endpoints, csrfToken }) {
    const api = useRef(createClient(endpoints, csrfToken, initialState.revision.id));
    const viewRef = useRef(null);
    const textRef = useRef(initialState.content);
    const timer = useRef(null);
    const docTimer = useRef(null);
    const docSeq = useRef(0);
    const pendingDoc = useRef(null);
    const inflight = useRef(0);
    const [state, setState] = useState(initialState);
    const [text, setText] = useState(initialState.content);
    const [document, setDocument] = useState(initialState.document);
    const [status, setStatus] = useState('Saved');
    const [selected, setSelected] = useState(null);
    const [failure, setFailure] = useState(null);
    const [stepKey, setStepKey] = useState('');
    const [stepType, setStepType] = useState('action');
    const [dirty, setDirty] = useState(false);
    const [textWidth, setTextWidth] = useState(() => {
        const stored = Number(sessionStorage.getItem('flowline-text-width'));

        return Number.isFinite(stored) && stored >= 180 ? stored : 320;
    });
    const locked = failure?.kind === 'stale' || failure?.kind === 'session';

    useEffect(() => {
        const onLeave = (event) => {
            if (dirty || status !== 'Saved') {
                event.preventDefault();
                event.returnValue = '';
            }
        };
        const onKey = (event) => {
            if (event.target.closest?.('.cm-editor')) {
                return;
            }

            const redo = (event.ctrlKey || event.metaKey) && (event.key === 'y' || (event.shiftKey && event.key.toLowerCase() === 'z'));
            const undo = (event.ctrlKey || event.metaKey) && !event.shiftKey && event.key.toLowerCase() === 'z';

            if (redo) {
                event.preventDefault();
                run(() => api.current.redo());
            } else if (undo) {
                event.preventDefault();
                run(() => api.current.undo());
            }
        };

        const onHide = () => {
            const pending = pendingDoc.current;

            if (pending) {
                pendingDoc.current = null;
                api.current.flushDocument(pending.document);
            }

            api.current.flushLayout();
        };

        window.addEventListener('beforeunload', onLeave);
        window.addEventListener('keydown', onKey);
        window.addEventListener('pagehide', onHide);

        return () => {
            window.removeEventListener('beforeunload', onLeave);
            window.removeEventListener('keydown', onKey);
            window.removeEventListener('pagehide', onHide);
        };
    }, [status, dirty]);

    function apply(next, keepText) {
        setState(next);

        if (!pendingDoc.current) {
            setDocument(next.document);
            setDirty(false);
        }

        setStatus('Saved');

        if (!keepText) {
            textRef.current = next.content;
            setText(next.content);
        }
    }

    async function run(action, { keepText = false, seq = null } = {}) {
        inflight.current += 1;
        setStatus('Saving…');

        try {
            const next = await action();
            inflight.current = Math.max(0, inflight.current - 1);
            const stale = seq != null && seq !== docSeq.current;

            if (stale) {
                if (inflight.current === 0) {
                    setStatus('Saved');
                }

                return;
            }

            if (next) {
                apply(next, keepText && textRef.current !== next.content);
            } else if (inflight.current === 0) {
                setStatus('Saved');
            }

            if (keepText && textRef.current !== next?.content) {
                schedule();
            }
        } catch (error) {
            inflight.current = Math.max(0, inflight.current - 1);

            if (error?.kind === 'offline') {
                setStatus('Not saved');
            } else if (error?.kind === 'stale' || error?.kind === 'session') {
                setFailure(error);
                setStatus('Not saved');
            } else {
                setStatus('Not saved');
            }
        }
    }

    function schedule() {
        clearTimeout(timer.current);
        setDirty(true);
        timer.current = setTimeout(() => {
            const snapshot = textRef.current;
            run(() => api.current.saveContent(snapshot), { keepText: true });
        }, 500);
    }

    function onText(value) {
        if (locked) {
            return;
        }

        textRef.current = value;
        setText(value);
        schedule();
    }

    function resizeText(event) {
        event.preventDefault();
        const startX = event.clientX;
        const startWidth = textWidth;

        function move(nextEvent) {
            const width = Math.min(720, Math.max(180, startWidth + nextEvent.clientX - startX));
            setTextWidth(width);
            sessionStorage.setItem('flowline-text-width', String(width));
        }

        function stop() {
            window.document.body.style.userSelect = '';
            window.document.body.style.cursor = '';
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', stop);
        }

        window.document.body.style.userSelect = 'none';
        window.document.body.style.cursor = 'col-resize';

        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', stop);
    }

    function linkStep({ sourceKey, handle, targetKey, create }) {
        if (!document) {
            return;
        }

        const next = create ? addStep(document, targetKey, 'end') : document;
        saveDocument(connectStep(next, sourceKey, handle, targetKey));
    }

    function saveDocument(nextDocument, { immediate = true } = {}) {
        if (locked) {
            return;
        }

        const seq = docSeq.current + 1;
        docSeq.current = seq;
        pendingDoc.current = { document: nextDocument, seq };
        setDocument(nextDocument);
        setDirty(true);
        clearTimeout(docTimer.current);

        const flush = () => {
            const pending = pendingDoc.current;

            if (!pending || pending.seq !== docSeq.current) {
                return;
            }

            pendingDoc.current = null;
            run(() => api.current.saveDocument(pending.document), { seq: pending.seq });
        };

        if (immediate) {
            flush();
        } else {
            docTimer.current = setTimeout(flush, 450);
        }
    }

    async function forceSave() {
        if (locked || status === 'Saving…') {
            return;
        }

        clearTimeout(docTimer.current);
        clearTimeout(timer.current);

        const pending = pendingDoc.current;
        pendingDoc.current = null;
        const positions = api.current.takeLayout();
        const content = !pending && textRef.current !== state.content ? textRef.current : null;

        if (!pending && content === null && positions === undefined) {
            return;
        }

        await run(async () => {
            const next = pending
                ? await api.current.saveDocument(pending.document)
                : content !== null
                    ? await api.current.saveContent(content)
                    : null;

            if (positions !== undefined) {
                await api.current.saveLayout(positions);
            }

            return next;
        }, { seq: pending?.seq ?? null, keepText: content !== null });
    }

    const language = state.process.format === 'json' ? json() : yaml();
    const extensions = [
        language,
        lintGutter(),
        linter((view) => (state.errors ?? []).filter((error) => error.line).map((error) => {
            const line = view.state.doc.line(Math.min(error.line, view.state.doc.lines));

            return {
                from: line.from,
                to: line.to,
                severity: error.severity === 'warning' ? 'warning' : 'error',
                message: error.message,
            };
        })),
    ];

    return (
        <div className="editor">
            <Toolbar
                name={state.process.name}
                status={status}
                canUndo={state.can_undo && !locked}
                canRedo={state.can_redo && !locked}
                canExport={state.is_valid && !locked}
                onUndo={() => run(() => api.current.undo())}
                onRedo={() => run(() => api.current.redo())}
                onReset={() => run(() => api.current.reset())}
                onSave={forceSave}
                saveLocked={locked}
                exportYaml={endpoints.exportYaml}
                exportJson={endpoints.exportJson}
            />
            {failure?.kind === 'stale' ? (
                <p className="editor-banner">
                    This process was changed in another tab. Reload the page.
                    <button type="button" onClick={() => window.location.reload()}>Reload</button>
                </p>
            ) : null}
            {failure?.kind === 'session' ? (
                <p className="editor-banner">
                    Your session expired. Log in again in a new tab, then press Retry.
                    <button type="button" onClick={() => run(() => failure.retry())}>Retry</button>
                </p>
            ) : null}
            <div className="editor__body" style={{ '--editor-text-width': `${textWidth}px` }}>
                <div className="editor__text">
                    <div className="editor__code">
                    <CodeMirror
                        value={text}
                        height="100%"
                        extensions={extensions}
                        editable={!locked}
                        onChange={onText}
                        onCreateEditor={(view) => {
                            viewRef.current = view;
                        }}
                        basicSetup={{ lineNumbers: true }}
                    />
                    </div>
                    {state.process.format === 'yaml' ? (
                        <p className="editor-hint">Editing on the diagram rewrites the text and drops YAML comments. Your uploaded original is kept unchanged.</p>
                    ) : null}
                </div>
                <button
                    type="button"
                    className="editor__split"
                    aria-label="Resize the text panel"
                    onPointerDown={resizeText}
                />
                <div className="editor__diagram">
                    <Diagram
                        graph={state.graph}
                        layout={state.layout}
                        document={document}
                        drawable={state.is_drawable && !locked}
                        selectedKey={selected}
                        onSelect={setSelected}
                        onPositions={(positions) => api.current.queueLayout(positions)}
                        onAutoLayout={() => {
                            setState((current) => ({ ...current, layout: null }));
                            run(() => api.current.saveLayout(null));
                        }}
                        onLink={linkStep}
                    />
                    <StepPanel
                        document={document}
                        stepKey={selected}
                        onChange={(next, options) => saveDocument(next, options)}
                        onDelete={(key) => {
                            saveDocument(deleteStep(document, key));
                            setSelected(null);
                        }}
                    />
                </div>
            </div>
            <div className="editor__footer">
                <SettingsPanel
                    document={document}
                    onChange={(next, options) => saveDocument(updateProcess(document, {
                        name: next.name,
                        description: next.description,
                        start: next.start,
                    }), options)}
                />
                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        try {
                            saveDocument(addStep(document, stepKey, stepType));
                            setStepKey('');
                        } catch (error) {
                            window.alert(error.message);
                        }
                    }}
                >
                    <input value={stepKey} onChange={(event) => setStepKey(event.target.value)} placeholder="new_step" />
                    <select value={stepType} onChange={(event) => setStepType(event.target.value)}>
                        <option value="action">action</option>
                        <option value="condition">condition</option>
                        <option value="switch">switch</option>
                        <option value="wait">wait</option>
                        <option value="end">end</option>
                    </select>
                    <button className="btn btn--primary" type="submit" disabled={!document || locked}>Add step</button>
                </form>
                <ErrorList
                    errors={state.errors}
                    onJump={(line) => {
                        const view = viewRef.current;

                        if (!view || !line) {
                            return;
                        }

                        const position = view.state.doc.line(Math.min(line, view.state.doc.lines)).from;
                        view.dispatch({ selection: { anchor: position }, scrollIntoView: true });
                        view.focus();
                    }}
                />
            </div>
        </div>
    );
}
