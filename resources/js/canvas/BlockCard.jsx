import { Handle, Position } from '@xyflow/react';
import { nodeSize } from './layout';

function DiamondCard({ data, classes, errors }) {
    const condition = data.type === 'condition';
    const { width, height } = nodeSize(data);

    return (
        <article className={`${classes} block-card--diamond`} style={{ width, height }} title={data.title}>
            <svg className="block-card__shape" viewBox="0 0 280 180" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="140,2 278,90 140,178 2,90" />
            </svg>
            <Handle type="target" position={Position.Top} />
            {data.isStart || errors.length > 0 ? (
                <div className="block-card__badges">
                    {data.isStart ? <span className="block-card__start">Start</span> : null}
                    {errors.length > 0 ? <span className="block-card__errors">{errors.length}</span> : null}
                </div>
            ) : null}
            <div className="block-card__diamond-text">
                <span className="block-card__kind">{condition ? 'IF' : 'SWITCH'}</span>
                <h3 className="block-card__title">{data.title}</h3>
                {!condition && data.subtitle ? <p className="block-card__subtitle">{data.subtitle}</p> : null}
            </div>
            {condition ? (
                <>
                    <span className="block-card__branch block-card__branch--yes">yes</span>
                    <span className="block-card__branch block-card__branch--no">no</span>
                    <Handle type="source" id="yes" position={Position.Left} title="Drag the yes arrow" />
                    <Handle type="source" id="no" position={Position.Right} title="Drag the no arrow" />
                </>
            ) : (
                <Handle type="source" id="case" position={Position.Bottom} title="Drag to the next step" />
            )}
        </article>
    );
}

function CustomerTurn({ data }) {
    const initial = (data.title ?? '').trim().charAt(0).toUpperCase() || '?';

    return (
        <article className="block-card block-card--turn" title={data.title}>
            <Handle type="target" position={Position.Top} isConnectable={false} />
            <span className="block-card__avatar" aria-hidden="true">{initial}</span>
            <span className="block-card__turn-name">{data.title}</span>
            <Handle type="source" position={Position.Bottom} isConnectable={false} />
        </article>
    );
}

export function BlockCard({ data, selected }) {
    if (data.kind === 'customer-turn') {
        return <CustomerTurn data={data} />;
    }

    const errors = Array.isArray(data.errors) ? data.errors : [];
    const processStep = Object.prototype.hasOwnProperty.call(data, 'key') && data.key;
    const diamond = processStep && (data.type === 'condition' || data.type === 'switch');
    const classes = [
        'block-card',
        data.variant === 'light' ? 'block-card--light' : 'block-card--dark',
        data.ghost ? 'block-card--ghost' : '',
        selected || data.selected ? 'block-card--selected' : '',
        errors.length > 0 ? 'block-card--error' : '',
    ].filter(Boolean).join(' ');

    if (diamond) {
        return <DiamondCard data={data} classes={classes} errors={errors} />;
    }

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
            {processStep ? (
                <Handle type="source" id="next" position={Position.Bottom} title="Drag to the next step" />
            ) : (
                <>
                    <Handle type="source" position={Position.Bottom} />
                    <Handle type="source" id="reply-out" position={Position.Right} className="block-card__reply-handle" style={{ top: '35%' }} />
                    <Handle type="target" id="reply-in" position={Position.Right} className="block-card__reply-handle" style={{ top: '65%' }} />
                </>
            )}
        </article>
    );
}
