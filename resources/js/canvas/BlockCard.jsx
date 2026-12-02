import { Handle, Position } from '@xyflow/react';

export function BlockCard({ data, selected }) {
    const errors = Array.isArray(data.errors) ? data.errors : [];
    const processStep = Object.prototype.hasOwnProperty.call(data, 'key') && data.key;
    const gate = processStep && (data.type === 'condition' || data.type === 'switch');
    const classes = [
        'block-card',
        data.variant === 'light' ? 'block-card--light' : 'block-card--dark',
        data.ghost ? 'block-card--ghost' : '',
        selected || data.selected ? 'block-card--selected' : '',
        errors.length > 0 ? 'block-card--error' : '',
        gate ? 'block-card--gate' : '',
    ].filter(Boolean).join(' ');

    const date = data.date
        ? new Date(data.date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
        : null;

    return (
        <article className={classes}>
            <Handle type="target" position={Position.Top} />
            {processStep ? (
                <>
                    {data.isStart ? <span className="block-card__start">Start</span> : null}
                    <h3 className="block-card__title">{data.title}</h3>
                    {data.type ? <p className="block-card__type">Type · {data.type}</p> : null}
                    {data.subtitle ? <p className="block-card__subtitle">{data.subtitle}</p> : null}
                    {data.type === 'condition' ? (
                        <p className="block-card__branches"><span>yes</span><span>no</span></p>
                    ) : null}
                </>
            ) : (
                <>
                    <div className="block-card__icon">{data.icon}</div>
                    <h3 className="block-card__title">{data.title}</h3>
                    {data.subtitle ? <p className="block-card__subtitle">{data.subtitle}</p> : null}
                    {date ? <time className="block-card__date">{date}</time> : null}
                </>
            )}
            {errors.length > 0 ? <span className="block-card__errors">{errors.length}</span> : null}
            {processStep && data.type === 'condition' ? (
                <>
                    <Handle type="source" id="yes" position={Position.Bottom} style={{ left: '22%' }} title="Drag the yes arrow" />
                    <Handle type="source" id="no" position={Position.Bottom} style={{ left: '78%' }} title="Drag the no arrow" />
                </>
            ) : null}
            {processStep && data.type === 'switch' ? (
                <Handle type="source" id="case" position={Position.Bottom} title="Drag to the next step" />
            ) : null}
            {processStep && data.type !== 'condition' && data.type !== 'switch' ? (
                <Handle type="source" id="next" position={Position.Bottom} title="Drag to the next step" />
            ) : null}
            {!processStep ? <Handle type="source" position={Position.Bottom} /> : null}
        </article>
    );
}
