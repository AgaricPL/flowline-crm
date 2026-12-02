const root = document.querySelector('[data-process-upload]');

if (root instanceof HTMLElement) {
    const form = root.querySelector('form[enctype]');
    const input = root.querySelector('input[type="file"]');
    const errors = root.querySelector('[data-upload-errors]');

    root.addEventListener('dragover', (event) => {
        event.preventDefault();
    });

    root.addEventListener('drop', (event) => {
        event.preventDefault();

        if (input instanceof HTMLInputElement && event.dataTransfer?.files?.[0]) {
            input.files = event.dataTransfer.files;
            form?.requestSubmit();
        }
    });

    if (input instanceof HTMLInputElement && form instanceof HTMLFormElement) {
        input.addEventListener('change', () => {
            if (input.files?.length) {
                form.requestSubmit();
            }
        });
    }

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: new FormData(form),
        });
        const body = await response.json();

        if (response.status === 201 && body.redirect) {
            window.location.href = body.redirect;

            return;
        }

        renderErrors(errors, body);
    });
}

function renderErrors(container, body) {
    if (!container) {
        return;
    }

    container.replaceChildren();
    const lines = [];

    if (Array.isArray(body.errors)) {
        for (const error of body.errors) {
            lines.push(error.line ? `Line ${error.line}: ${error.message}` : error.message);
        }
    } else if (body.errors && typeof body.errors === 'object') {
        for (const messages of Object.values(body.errors)) {
            for (const message of [].concat(messages)) {
                lines.push(message);
            }
        }
    }

    if (lines.length === 0 && body.message) {
        lines.push(body.message);
    }

    for (const line of lines) {
        const row = document.createElement('p');
        row.textContent = line;
        container.append(row);
    }
}
