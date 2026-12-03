import { addCase, removeCase, setCase, setLink, setStepType, updateStep } from './documentOps';

const channels = ['email', 'phone', 'sms', 'meeting'];
const types = ['action', 'condition', 'switch', 'wait', 'end'];

export function StepPanel({ document, stepKey, onChange, onDelete }) {
    if (!document || !stepKey || !document.steps?.[stepKey]) {
        return null;
    }

    const step = document.steps[stepKey];
    const keys = Object.keys(document.steps);

    function patch(fields, immediate = true) {
        onChange(updateStep(document, stepKey, fields), { immediate });
    }

    return (
        <aside className="editor-step">
            <p className="editor-step__key">Step <span>{stepKey}</span></p>
            <label>
                Type
                <select value={step.type ?? 'action'} onChange={(event) => onChange(setStepType(document, stepKey, event.target.value))}>
                    {types.map((type) => <option key={type} value={type}>{type}</option>)}
                </select>
            </label>
            <label>
                Title
                <input value={step.title ?? ''} onChange={(event) => patch({ title: event.target.value }, false)} />
            </label>
            {step.type === 'action' ? (
                <label>
                    Channel
                    <select value={step.channel ?? ''} onChange={(event) => patch({ channel: event.target.value || null })}>
                        <option value="">None</option>
                        {channels.map((channel) => <option key={channel} value={channel}>{channel}</option>)}
                    </select>
                </label>
            ) : null}
            {step.type === 'wait' ? (
                <label>
                    Duration
                    <input value={step.duration ?? ''} onChange={(event) => patch({ duration: event.target.value }, false)} />
                </label>
            ) : null}
            {step.type === 'action' || step.type === 'wait' ? (
                <LinkField label="Next" value={step.next ?? ''} keys={keys} onChange={(target) => onChange(setLink(document, stepKey, 'next', target))} />
            ) : null}
            {step.type === 'condition' ? (
                <>
                    <LinkField label="Yes" value={step.yes ?? ''} keys={keys} onChange={(target) => onChange(setLink(document, stepKey, 'yes', target))} />
                    <LinkField label="No" value={step.no ?? ''} keys={keys} onChange={(target) => onChange(setLink(document, stepKey, 'no', target))} />
                </>
            ) : null}
            {step.type === 'switch' ? (
                <div>
                    {(step.cases ?? []).map((item, index) => (
                        <div key={index} className="editor-case">
                            <input
                                value={item.when ?? ''}
                                onChange={(event) => onChange(setCase(document, stepKey, index, { when: event.target.value }), { immediate: false })}
                            />
                            <select
                                value={item.next ?? ''}
                                onChange={(event) => onChange(setCase(document, stepKey, index, { next: event.target.value || null }))}
                            >
                                <option value="">Next</option>
                                {keys.map((key) => <option key={key} value={key}>{key}</option>)}
                            </select>
                            <button className="btn" type="button" onClick={() => onChange(removeCase(document, stepKey, index))}>Remove</button>
                        </div>
                    ))}
                    <button className="btn" type="button" onClick={() => onChange(addCase(document, stepKey))}>Add case</button>
                </div>
            ) : null}
            <button className="btn editor-step__delete" type="button" onClick={() => onDelete(stepKey)}>Delete step</button>
        </aside>
    );
}

function LinkField({ label, value, keys, onChange }) {
    return (
        <label>
            {label}
            <select value={value} onChange={(event) => onChange(event.target.value || null)}>
                <option value="">None</option>
                {keys.map((key) => <option key={key} value={key}>{key}</option>)}
            </select>
        </label>
    );
}
