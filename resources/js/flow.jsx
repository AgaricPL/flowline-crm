import { useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Background, Controls, ReactFlow } from '@xyflow/react';
import { BlockCard } from './canvas/BlockCard';
import { toFlowEdges } from './canvas/edges';
import { layoutGraph, nodeSize } from './canvas/layout';

const nodeTypes = { block: BlockCard };
const READABLE_ZOOM = 0.85;

// Show the whole timeline when it fits; otherwise start at its beginning at a readable zoom.
function showStart(instance, nodes, element) {
    const left = Math.min(...nodes.map((node) => node.position.x));
    const right = Math.max(...nodes.map((node) => node.position.x + nodeSize(node.data).width));
    const top = Math.min(...nodes.map((node) => node.position.y));
    const bottom = Math.max(...nodes.map((node) => node.position.y + nodeSize(node.data).height));
    const fitZoom = element
        ? Math.min(element.clientWidth / (right - left + 80), element.clientHeight / (bottom - top + 80))
        : 1;

    if (fitZoom >= READABLE_ZOOM * 0.75) {
        instance.fitView({ maxZoom: 1 });

        return;
    }

    instance.setViewport({
        x: element.clientWidth / 2 - ((left + right) / 2) * READABLE_ZOOM,
        y: 40 - top * READABLE_ZOOM,
        zoom: READABLE_ZOOM,
    });
}

function FlowCanvas({ graph }) {
    const [nodes, setNodes] = useState([]);
    const [edges, setEdges] = useState([]);
    const [positions, setPositions] = useState({});
    const flowRef = useRef(null);
    const canvasRef = useRef(null);
    const fitted = useRef(false);

    function fitOnce(instance, laidOut) {
        if (fitted.current || !instance || laidOut.length === 0) {
            return;
        }

        fitted.current = true;
        requestAnimationFrame(() => showStart(instance, laidOut, canvasRef.current));
    }

    useEffect(() => {
        fitOnce(flowRef.current, nodes);
    }, [nodes]);

    async function arrange(nextPositions) {
        const prepared = graph.nodes.map((node) => ({
            id: node.id,
            type: 'block',
            data: { ...node },
            position: { x: 0, y: 0 },
        }));

        // Reply arrows are drawn, but only the chain decides the layout, so the timeline stays one column.
        const chain = graph.edges.filter((edge) => edge.label !== 'reply');

        setNodes(await layoutGraph(prepared, chain, { positions: nextPositions }));
        let lane = 0;

        setEdges(toFlowEdges(graph.edges).map((edge) => (edge.label === 'reply'
            ? {
                ...edge,
                sourceHandle: 'reply-out',
                targetHandle: 'reply-in',
                pathOptions: { offset: 18 + 16 * (lane++ % 4) },
                style: { ...edge.style, strokeDasharray: '6 4' },
            }
            : edge)));
    }

    useEffect(() => {
        arrange(positions);
    }, [positions]);

    return (
        <div className="flow-canvas" ref={canvasRef}>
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
                onInit={(instance) => {
                    flowRef.current = instance;
                    fitOnce(instance, nodes);
                }}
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
