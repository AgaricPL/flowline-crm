export function Toolbar({ name, status, canUndo, canRedo, canExport, onUndo, onRedo, onReset, onSave, saveLocked, exportYaml, exportJson }) {
    return (
        <div className="editor-toolbar">
            <strong className="editor-toolbar__name">{name}</strong>
            <button className="btn" type="button" onClick={onUndo} disabled={!canUndo}>Undo</button>
            <button className="btn" type="button" onClick={onRedo} disabled={!canRedo}>Redo</button>
            <button className="btn" type="button" onClick={onReset}>Original</button>
            <a
                className="btn btn--primary"
                href={canExport ? exportYaml : undefined}
                title={canExport ? 'Download YAML' : 'Fix the errors before exporting.'}
                aria-disabled={!canExport}
            >Export YAML</a>
            <a
                className="btn btn--primary"
                href={canExport ? exportJson : undefined}
                title={canExport ? 'Download JSON' : 'Fix the errors before exporting.'}
                aria-disabled={!canExport}
            >Export JSON</a>
            {status === 'Not saved' ? <span className="editor-status">Not saved</span> : null}
            <button className="btn editor-save" type="button" onClick={onSave} disabled={saveLocked || status === 'Saving…'}>
                {status === 'Saving…' ? 'Saving…' : 'Save'}
            </button>
        </div>
    );
}
