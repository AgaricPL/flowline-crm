const form = document.querySelector('[data-process-upload]');

if (form instanceof HTMLFormElement) {
    const input = form.querySelector('input[type="file"]');
    const errors = form.querySelector('[data-upload-errors]');

    form.addEventListener('dragover', (event) => {
        event.preventDefault();
    });

    form.addEventListener('drop', (event) => {
        event.preventDefault();

        if (input instanceof HTMLInputElement && event.dataTransfer?.files?.[0]) {
            input.files = event.dataTransfer.files;
        }
    });

    form.addEventListener('submit', async (event) => {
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
    const title = document.createElement('p');
    title.textContent = body.message ?? '';
    container.append(title);

    const lines = [];

    if (Array.isArray(body.errors)) {
        for (const error of body.errors) {
            lines.push(error.line ? `Line ${error.line}: ${error.message}` : error.message);
        }
    } else if (body.errors && typeof body.errors === 'object') {
        for (const messages of Object.values(body.errors)) {
            for (const message of messages) {
                lines.push(message);
            }
        }
    }

    for (const line of lines) {
        const row = document.createElement('p');
        row.textContent = line;
        container.append(row);
    }
}
