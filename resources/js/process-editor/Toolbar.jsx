export function Toolbar({ name, status, canUndo, canRedo, canExport, onUndo, onRedo, onReset, exportYaml, exportJson }) {
    return (
        <div className="editor-toolbar">
            <strong>{name}</strong>
            <button type="button" onClick={onUndo} disabled={!canUndo}>Undo</button>
            <button type="button" onClick={onRedo} disabled={!canRedo}>Redo</button>
            <button type="button" onClick={onReset}>Original</button>
            <details className="editor-export">
                <summary>Export</summary>
                <a
                    href={canExport ? exportYaml : undefined}
                    title={canExport ? 'Download YAML' : 'Fix the errors before exporting.'}
                    aria-disabled={!canExport}
                >YAML</a>
                <a
                    href={canExport ? exportJson : undefined}
                    title={canExport ? 'Download JSON' : 'Fix the errors before exporting.'}
                    aria-disabled={!canExport}
                >JSON</a>
            </details>
            <span className="editor-status">{status}</span>
        </div>
    );
}
