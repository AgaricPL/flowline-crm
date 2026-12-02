import { MarkerType } from '@xyflow/react';

export function toFlowEdges(edges) {
    return edges.map((edge) => ({
        id: edge.id,
        source: edge.source,
        target: edge.target,
        label: edge.label || undefined,
        type: 'smoothstep',
        markerEnd: { type: MarkerType.ArrowClosed },
        style: edge.broken
            ? { stroke: '#dc2626', strokeDasharray: '6 4' }
            : undefined,
    }));
}
