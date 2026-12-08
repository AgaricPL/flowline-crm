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

export function freshStepKey(document) {
    let index = 1;

    while (Object.prototype.hasOwnProperty.call(document.steps, `step_${index}`)) {
        index += 1;
    }

    return `step_${index}`;
}

export function connectStep(document, sourceKey, handle, targetKey) {
    if (!document?.steps?.[sourceKey] || !document.steps[targetKey] || sourceKey === targetKey) {
        return document;
    }

    const step = document.steps[sourceKey];

    if (step.type === 'condition') {
        // A condition links only through yes and no; any other handle must not add a 'next'.
        if (handle !== 'yes' && handle !== 'no') {
            return document;
        }

        let next = setLink(document, sourceKey, handle, targetKey);
        const other = handle === 'yes' ? 'no' : 'yes';

        if (!next.steps[sourceKey][other]) {
            next = setLink(next, sourceKey, other, targetKey);
        }

        return next;
    }

    if (step.type === 'switch') {
        const next = copy(document);
        const cases = [...(next.steps[sourceKey].cases ?? []), { when: 'next', next: targetKey }];

        if (cases.length < 2) {
            cases.push({ when: 'else', next: targetKey });
        }

        next.steps[sourceKey] = { ...next.steps[sourceKey], cases };

        return next;
    }

    if (step.type === 'end') {
        const next = copy(document);
        next.steps[sourceKey] = { ...next.steps[sourceKey], type: 'action', next: targetKey };

        return next;
    }

    return setLink(document, sourceKey, 'next', targetKey);
}

export function setStepType(document, key, type) {
    const allowed = ['action', 'condition', 'switch', 'wait', 'end'];

    if (!allowed.includes(type) || !document?.steps?.[key] || document.steps[key].type === type) {
        return document;
    }

    const next = copy(document);
    const current = next.steps[key];
    const linked = current.next
        || current.yes
        || current.no
        || current.cases?.find((item) => item?.next)?.next
        || null;
    const step = { type, title: current.title ?? key };

    if (current.description) {
        step.description = current.description;
    }

    if (type === 'action') {
        if (current.channel) {
            step.channel = current.channel;
        }

        if (linked) {
            step.next = linked;
        }
    }

    if (type === 'wait') {
        step.duration = current.duration || '1 day';

        if (linked) {
            step.next = linked;
        }
    }

    if (type === 'condition') {
        if (current.yes || linked) {
            step.yes = current.yes || linked;
        }

        if (current.no || linked) {
            step.no = current.no || linked;
        }
    }

    if (type === 'switch') {
        const cases = Array.isArray(current.cases)
            ? current.cases.map((item) => ({ when: item?.when ?? '', next: item?.next ?? '' }))
            : [];

        while (cases.length < 2) {
            cases.push({ when: cases.length === 0 ? 'yes' : 'no', next: linked || '' });
        }

        step.cases = cases;
    }

    next.steps[key] = step;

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
