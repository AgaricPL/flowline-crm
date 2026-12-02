import { useEffect, useRef, useState } from 'react';
import { Background, Controls, ReactFlow } from '@xyflow/react';
import { BlockCard } from '../canvas/BlockCard';
import { layoutGraph } from '../canvas/layout';
import { toFlowEdges } from '../canvas/edges';

const nodeTypes = { block: BlockCard };

export function Diagram({ graph, layout, drawable, selectedKey, onSelect, onLayout }) {
    const [nodes, setNodes] = useState([]);
    const [edges, setEdges] = useState([]);
    const lastGraph = useRef(graph);
    const dragTimer = useRef(null);

    if (drawable && graph) {
        lastGraph.current = graph;
    }

    const shown = drawable ? graph : lastGraph.current;

    useEffect(() => {
        if (!shown) {
            return undefined;
        }

        let cancelled = false;
        const positions = {};

        for (const node of shown.nodes) {
            if (layout?.[node.key]) {
                positions[node.id] = layout[node.key];
            }
        }

        const prepared = shown.nodes.map((node) => ({
            id: node.id,
            type: 'block',
            data: {
                ...node,
                isStart: node.is_start,
                selected: node.key === selectedKey,
            },
            position: { x: 0, y: 0 },
        }));

        layoutGraph(prepared, shown.edges, { positions }).then((laidOut) => {
            if (!cancelled) {
                setNodes(laidOut);
                setEdges(toFlowEdges(shown.edges));
            }
        });

        return () => {
            cancelled = true;
        };
    }, [shown, layout, selectedKey]);

    return (
        <div className={`flow-canvas ${drawable ? '' : 'editor-diagram--locked'}`}>
            {!drawable ? <p className="editor-banner">Fix the errors in the text to edit the diagram.</p> : null}
            <button type="button" className="flow-canvas__layout" onClick={() => onLayout(null)} disabled={!drawable}>
                Auto-layout
            </button>
            <ReactFlow
                nodes={nodes}
                edges={edges}
                nodeTypes={nodeTypes}
                nodesDraggable={drawable}
                nodesConnectable={false}
                elementsSelectable={drawable}
                onNodeClick={(_, node) => {
                    if (drawable && node.data.key && !node.data.ghost) {
                        onSelect(node.data.key);
                    }
                }}
                onNodeDragStop={(_, node) => {
                    if (!drawable || !node.data.key || node.data.ghost) {
                        return;
                    }

                    const next = { ...(layout ?? {}), [node.data.key]: node.position };
                    clearTimeout(dragTimer.current);
                    dragTimer.current = setTimeout(() => onLayout(next), 500);
                }}
                fitView
            >
                <Controls />
                <Background />
            </ReactFlow>
        </div>
    );
}
