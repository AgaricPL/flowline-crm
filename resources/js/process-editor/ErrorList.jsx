export function ErrorList({ errors, onJump }) {
    if (!errors?.length) {
        return null;
    }

    return (
        <ul className="editor-errors">
            {errors.map((error, index) => (
                <li key={`${error.path}-${index}`}>
                    <button type="button" onClick={() => onJump(error.line)}>
                        {error.line ? `Line ${error.line}: ${error.message}` : error.message}
                    </button>
                </li>
            ))}
        </ul>
    );
}
