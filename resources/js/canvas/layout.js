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

const BRANCH_LABELS = ['yes', 'no'];

function isCondition(data = {}) {
    return Boolean(data.key) && data.type === 'condition';
}

function branchPortId(nodeId, label) {
    return `${nodeId}::${label}`;
}

// The diamond draws "yes" on its left corner and "no" on its right corner. Without ports ELK
// does not know that and may put the "yes" target on the right, so both arrows cross and overlap.
function toElkNode(node) {
    const size = nodeSize(node.data);

    if (!isCondition(node.data)) {
        return { id: node.id, ...size };
    }

    return {
        id: node.id,
        ...size,
        layoutOptions: { 'elk.portConstraints': 'FIXED_POS' },
        ports: [
            {
                id: branchPortId(node.id, 'yes'),
                x: 0,
                y: size.height / 2,
                width: 1,
                height: 1,
                layoutOptions: { 'elk.port.side': 'WEST' },
            },
            {
                id: branchPortId(node.id, 'no'),
                x: size.width - 1,
                y: size.height / 2,
                width: 1,
                height: 1,
                layoutOptions: { 'elk.port.side': 'EAST' },
            },
        ],
    };
}

export async function layoutGraph(nodes, edges, { positions = {} } = {}) {
    const conditions = new Set(nodes.filter((node) => isCondition(node.data)).map((node) => node.id));

    const laidOut = await elk.layout({
        id: 'root',
        layoutOptions: {
            'elk.algorithm': 'layered',
            'elk.direction': 'DOWN',
            'elk.spacing.nodeNode': '40',
            'elk.layered.spacing.nodeNodeBetweenLayers': '56',
        },
        children: nodes.map(toElkNode),
        edges: edges.map((edge) => ({
            id: edge.id,
            sources: [
                conditions.has(edge.source) && BRANCH_LABELS.includes(edge.label)
                    ? branchPortId(edge.source, edge.label)
                    : edge.source,
            ],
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
