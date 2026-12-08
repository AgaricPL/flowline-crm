import { createRoot } from 'react-dom/client';
import { Editor } from './Editor';

const root = document.getElementById('process-editor');

if (root?.dataset.state && root.dataset.endpoints) {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    createRoot(root).render(
        <Editor
            initialState={JSON.parse(root.dataset.state)}
            endpoints={JSON.parse(root.dataset.endpoints)}
            csrfToken={token}
        />,
    );
}
