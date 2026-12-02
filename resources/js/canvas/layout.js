import ELK from 'elkjs/lib/elk.bundled.js';

const elk = new ELK();

export function nodeSize(data = {}) {
    if (data.kind === 'customer-turn') {
        return { width: 120, height: 44 };
    }

    if (data.key && (data.type === 'condition' || data.type === 'switch')) {
        return { width: 280, height: 180 };
    }

    return { width: 220, height: 110 };
}

export async function layoutGraph(nodes, edges, { positions = {} } = {}) {
    const laidOut = await elk.layout({
        id: 'root',
        layoutOptions: {
            'elk.algorithm': 'layered',
            'elk.direction': 'DOWN',
            'elk.spacing.nodeNode': '40',
            'elk.layered.spacing.nodeNodeBetweenLayers': '56',
        },
        children: nodes.map((node) => ({
            id: node.id,
            ...nodeSize(node.data),
        })),
        edges: edges.map((edge) => ({
            id: edge.id,
            sources: [edge.source],
            targets: [edge.target],
        })),
    });

    const placed = Object.fromEntries((laidOut.children ?? []).map((child) => [child.id, child]));

    return nodes.map((node) => ({
        ...node,
        position: positions[node.id] ?? {
            x: placed[node.id]?.x ?? 0,
            y: placed[node.id]?.y ?? 0,
        },
    }));
}
