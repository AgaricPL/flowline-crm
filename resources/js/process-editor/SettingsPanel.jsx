export function SettingsPanel({ document, onChange }) {
    if (!document) {
        return null;
    }

    return (
        <form className="editor-settings" onSubmit={(event) => event.preventDefault()}>
            <label>
                Name
                <input
                    value={document.name ?? ''}
                    onChange={(event) => onChange(update(document, { name: event.target.value }), { immediate: false })}
                />
            </label>
            <label>
                Description
                <input
                    value={document.description ?? ''}
                    onChange={(event) => onChange(update(document, { description: event.target.value }), { immediate: false })}
                />
            </label>
            <label>
                Start
                <select
                    value={document.start ?? ''}
                    onChange={(event) => onChange(update(document, { start: event.target.value }))}
                >
                    {Object.keys(document.steps ?? {}).map((key) => <option key={key} value={key}>{key}</option>)}
                </select>
            </label>
        </form>
    );
}

function update(document, fields) {
    return { ...document, ...fields };
}
