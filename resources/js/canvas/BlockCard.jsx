import { Handle, Position } from '@xyflow/react';

export function BlockCard({ data, selected }) {
    const errors = Array.isArray(data.errors) ? data.errors : [];
    const classes = [
        'block-card',
        data.variant === 'light' ? 'block-card--light' : 'block-card--dark',
        data.ghost ? 'block-card--ghost' : '',
        selected || data.selected ? 'block-card--selected' : '',
        errors.length > 0 ? 'block-card--error' : '',
    ].filter(Boolean).join(' ');

    const date = data.date
        ? new Date(data.date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
        : null;

    return (
        <article className={classes}>
            <Handle type="target" position={Position.Top} />
            {data.isStart ? <span className="block-card__start">Start</span> : null}
            <div className="block-card__icon">{data.icon}</div>
            <h3 className="block-card__title">{data.title}</h3>
            {data.subtitle ? <p className="block-card__subtitle">{data.subtitle}</p> : null}
            {date ? <time className="block-card__date">{date}</time> : null}
            {errors.length > 0 ? <span className="block-card__errors">{errors.length}</span> : null}
            <Handle type="source" position={Position.Bottom} />
        </article>
    );
}
