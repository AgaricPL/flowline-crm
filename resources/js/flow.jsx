import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Background, Controls, ReactFlow } from '@xyflow/react';
import { BlockCard } from './canvas/BlockCard';
import { toFlowEdges } from './canvas/edges';
import { layoutGraph } from './canvas/layout';

const nodeTypes = { block: BlockCard };

function FlowCanvas({ graph }) {
    const [nodes, setNodes] = useState([]);
    const [edges, setEdges] = useState([]);
    const [positions, setPositions] = useState({});

    async function arrange(nextPositions) {
        const prepared = graph.nodes.map((node) => ({
            id: node.id,
            type: 'block',
            data: { ...node },
            position: { x: 0, y: 0 },
        }));

        setNodes(await layoutGraph(prepared, graph.edges, { positions: nextPositions }));
        setEdges(toFlowEdges(graph.edges));
    }

    useEffect(() => {
        arrange(positions);
    }, [positions]);

    return (
        <div className="flow-canvas">
            <button type="button" className="btn flow-canvas__layout" onClick={() => setPositions({})}>
                Auto-layout
            </button>
            <ReactFlow
                nodes={nodes}
                edges={edges}
                nodeTypes={nodeTypes}
                nodesDraggable
                nodesConnectable={false}
                elementsSelectable={false}
                onNodeDragStop={(_, node) => {
                    setPositions((current) => ({ ...current, [node.id]: node.position }));
                }}
                fitView
            >
                <Controls />
                <Background />
            </ReactFlow>
        </div>
    );
}

const root = document.getElementById('flow-root');

if (root?.dataset.graph) {
    createRoot(root).render(<FlowCanvas graph={JSON.parse(root.dataset.graph)} />);
}
