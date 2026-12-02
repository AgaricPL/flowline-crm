import { useEffect, useRef, useState } from 'react';
import CodeMirror from '@uiw/react-codemirror';
import { yaml } from '@codemirror/lang-yaml';
import { json } from '@codemirror/lang-json';
import { lintGutter, linter } from '@codemirror/lint';
import { createClient } from './api';
import { addStep, deleteStep, updateProcess } from './documentOps';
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
    const [state, setState] = useState(initialState);
    const [text, setText] = useState(initialState.content);
    const [document, setDocument] = useState(initialState.document);
    const [status, setStatus] = useState('Saved');
    const [selected, setSelected] = useState(null);
    const [failure, setFailure] = useState(null);
    const [stepKey, setStepKey] = useState('');
    const [stepType, setStepType] = useState('action');
    const locked = failure?.kind === 'stale' || failure?.kind === 'session';

    useEffect(() => {
        const onLeave = (event) => {
            if (status !== 'Saved') {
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

        window.addEventListener('beforeunload', onLeave);
        window.addEventListener('keydown', onKey);

        return () => {
            window.removeEventListener('beforeunload', onLeave);
            window.removeEventListener('keydown', onKey);
        };
    }, [status]);

    function apply(next, keepText) {
        setState(next);
        setDocument(next.document);
        setStatus('Saved');

        if (!keepText) {
            textRef.current = next.content;
            setText(next.content);
        }
    }

    async function run(action, { keepText = false } = {}) {
        setStatus('Saving…');

        try {
            const next = await action();

            if (next) {
                apply(next, keepText && textRef.current !== next.content);
            } else {
                setStatus('Saved');
            }

            if (keepText && textRef.current !== next?.content) {
                schedule();
            }
        } catch (error) {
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
        setStatus('Saving…');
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

    function saveDocument(nextDocument) {
        if (locked) {
            return;
        }

        clearTimeout(timer.current);
        setDocument(nextDocument);
        run(() => api.current.saveDocument(nextDocument));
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
            <div className="editor__body">
                <div className="editor__text">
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
                    {state.process.format === 'yaml' ? (
                        <p className="editor-hint">Editing on the diagram rewrites the text and drops YAML comments. Your uploaded original is kept unchanged.</p>
                    ) : null}
                </div>
                <div className="editor__diagram">
                    <Diagram
                        graph={state.graph}
                        layout={state.layout}
                        drawable={state.is_drawable && !locked}
                        selectedKey={selected}
                        onSelect={setSelected}
                        onLayout={(positions) => {
                            setState((current) => ({ ...current, layout: positions }));
                            run(() => api.current.saveLayout(positions));
                        }}
                    />
                    <StepPanel
                        document={document}
                        stepKey={selected}
                        onChange={saveDocument}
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
                    onChange={(next) => saveDocument(updateProcess(document, {
                        name: next.name,
                        description: next.description,
                        start: next.start,
                    }))}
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
                    <button type="submit" disabled={!document || locked}>Add step</button>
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
