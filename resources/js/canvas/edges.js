import { MarkerType } from '@xyflow/react';

export function toFlowEdges(edges) {
    return edges.map((edge) => {
        const stroke = edge.broken ? '#dc2626' : '#3f3f46';

        return {
            id: edge.id,
            source: edge.source,
            target: edge.target,
            label: edge.label || undefined,
            labelStyle: { fill: '#292524', fontWeight: 600 },
            type: 'smoothstep',
            markerEnd: { type: MarkerType.ArrowClosed, color: stroke, width: 18, height: 18 },
            style: edge.broken
                ? { stroke, strokeWidth: 2, strokeDasharray: '6 4' }
                : { stroke, strokeWidth: 2 },
        };
    });
}
