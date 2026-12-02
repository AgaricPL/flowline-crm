const keyPattern = /^[a-z0-9_]+$/;

function copy(document) {
    return structuredClone(document);
}

export function updateStep(document, key, fields) {
    const next = copy(document);
    next.steps[key] = { ...next.steps[key], ...fields };

    return next;
}

export function setLink(document, key, field, target) {
    const next = copy(document);

    if (target === null || target === '') {
        delete next.steps[key][field];
    } else {
        next.steps[key][field] = target;
    }

    return next;
}

export function setCase(document, key, index, patch) {
    const next = copy(document);
    const item = { ...next.steps[key].cases[index] };

    if ('when' in patch) {
        item.when = patch.when;
    }

    if ('next' in patch) {
        item.next = patch.next;
    }

    next.steps[key].cases[index] = item;

    return next;
}

export function addCase(document, key) {
    const next = copy(document);
    next.steps[key].cases = [...(next.steps[key].cases ?? []), { when: '', next: '' }];

    return next;
}

export function removeCase(document, key, index) {
    const next = copy(document);
    next.steps[key].cases = next.steps[key].cases.filter((_, itemIndex) => itemIndex !== index);

    return next;
}

export function addStep(document, key, type) {
    if (!keyPattern.test(key) || /^\d+$/.test(key)) {
        throw new Error('Step keys may only contain lowercase letters, digits and underscores.');
    }

    if (Object.prototype.hasOwnProperty.call(document.steps, key)) {
        throw new Error(`Step '${key}' already exists.`);
    }

    const next = copy(document);
    next.steps[key] = { type, title: `New ${type} step` };

    return next;
}

export function deleteStep(document, key) {
    const next = copy(document);
    delete next.steps[key];

    for (const step of Object.values(next.steps)) {
        for (const field of ['next', 'yes', 'no']) {
            if (step[field] === key) {
                delete step[field];
            }
        }

        if (Array.isArray(step.cases)) {
            step.cases = step.cases.map((item) => (
                item.next === key ? { ...item, next: null } : item
            ));
        }
    }

    return next;
}

export function updateProcess(document, fields) {
    const next = copy(document);

    for (const [field, value] of Object.entries(fields)) {
        if (value === null || value === '') {
            delete next[field];
        } else {
            next[field] = value;
        }
    }

    return next;
}
