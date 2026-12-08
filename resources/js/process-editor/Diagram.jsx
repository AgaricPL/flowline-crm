import { useEffect, useRef, useState } from 'react';
import { Background, Controls, ReactFlow } from '@xyflow/react';
import { BlockCard } from '../canvas/BlockCard';
import { layoutGraph } from '../canvas/layout';
import { toFlowEdges } from '../canvas/edges';
import { freshStepKey } from './documentOps';

const nodeTypes = { block: BlockCard };

function structureOf(graph) {
    if (!graph) {
        return '';
    }

    const nodes = graph.nodes.map((node) => `${node.id}:${node.type ?? ''}`).join('|');
    const edges = graph.edges.map((edge) => edge.id).join('|');

    return `${nodes}#${edges}`;
}

function dataOf(graph) {
    if (!graph) {
        return '';
    }

    return graph.nodes.map((node) => `${node.id}:${node.title}:${node.subtitle ?? ''}:${(node.errors ?? []).join(',')}:${node.is_start ? 1 : 0}`).join('|');
}

function keyOf(id) {
    return typeof id === 'string' && id.startsWith('step-') ? id.slice(5) : null;
}

// The handle depends on the source step's type: a switch case may itself be called "yes" or "no".
function sourceHandle(sourceType, label) {
    if (sourceType === 'condition') {
        return label === 'yes' || label === 'no' ? label : null;
    }

    return sourceType === 'switch' ? 'case' : 'next';
}

function layoutSignature(layout) {
    if (!layout) {
        return '';
    }

    return Object.keys(layout).sort().map((key) => {
        const point = layout[key] ?? {};
        const x = Number(point.x);
        const y = Number(point.y);

        return `${key}:${Number.isFinite(x) ? x : ''},${Number.isFinite(y) ? y : ''}`;
    }).join('|');
}

export function Diagram({ graph, layout, drawable, selectedKey, document, onSelect, onPositions, onAutoLayout, onLink }) {
    const [nodes, setNodes] = useState([]);
    const [edges, setEdges] = useState([]);
    const [arrange, setArrange] = useState(0);
    const layoutKey = layoutSignature(layout);
    const positionsRef = useRef(layout ?? {});
    const seenLayout = useRef(layoutKey);
    const selectedRef = useRef(selectedKey);
    const flowRef = useRef(null);
    const fitted = useRef(false);
    selectedRef.current = selectedKey;
    const lastGraph = useRef(graph);

    if (drawable && graph) {
        lastGraph.current = graph;
    }

    const shown = drawable ? graph : lastGraph.current;
    const structureKey = structureOf(shown);
    const dataKey = dataOf(shown);

    useEffect(() => {
        if (!shown) {
            return undefined;
        }

        if (seenLayout.current !== layoutKey) {
            seenLayout.current = layoutKey;
            positionsRef.current = layout ?? {};
        }

        const saved = {};

        for (const node of shown.nodes) {
            if (positionsRef.current[node.key]) {
                saved[node.id] = positionsRef.current[node.key];
            }
        }

        const prepared = shown.nodes.map((node) => ({
            id: node.id,
            type: 'block',
            connectable: drawable && !node.ghost,
            data: { ...node, isStart: node.is_start, selected: node.key === selectedKey },
            position: saved[node.id] ?? { x: 0, y: 0 },
        }));
        const typeOf = Object.fromEntries(shown.nodes.map((node) => [node.id, node.type]));
        const nextEdges = toFlowEdges(shown.edges)
            .map((edge) => ({ ...edge, sourceHandle: sourceHandle(typeOf[edge.source], edge.label) }))
            .filter((edge) => edge.sourceHandle !== null);

        const remember = (laidOut) => {
            const positions = {};

            for (const node of laidOut) {
                if (node.data?.key && !node.data.ghost) {
                    positions[node.data.key] = { x: node.position.x, y: node.position.y };
                }
            }

            positionsRef.current = { ...positionsRef.current, ...positions };
        };

        const place = (laidOut) => {
            setNodes(laidOut.map((node) => {
                const selected = node.data?.key === selectedRef.current;

                return {
                    ...node,
                    selected,
                    data: { ...node.data, selected },
                };
            }));
            setEdges(nextEdges);

            if (!fitted.current && laidOut.length > 0 && flowRef.current) {
                fitted.current = true;
                requestAnimationFrame(() => flowRef.current?.fitView());
            }
        };

        if (prepared.length > 0 && prepared.every((node) => saved[node.id])) {
            place(prepared);

            return undefined;
        }

        let cancelled = false;

        layoutGraph(prepared, shown.edges, { positions: saved }).then((laidOut) => {
            if (cancelled) {
                return;
            }

            remember(laidOut);
            place(laidOut);
        });

        return () => {
            cancelled = true;
        };
    }, [structureKey, arrange, layoutKey]);

    useEffect(() => {
        if (!shown) {
            return;
        }

        const byId = Object.fromEntries(shown.nodes.map((node) => [node.id, node]));

        setNodes((current) => current.map((node) => {
            const fresh = byId[node.id];

            if (!fresh) {
                return node;
            }

            const selected = fresh.key === selectedKey;

            return {
                ...node,
                selected,
                data: { ...node.data, ...fresh, isStart: fresh.is_start, selected },
            };
        }));
    }, [dataKey, selectedKey]);

    function draft(nextNodes) {
        const positions = {};

        for (const node of nextNodes) {
            if (node.data?.key && !node.data.ghost) {
                positions[node.data.key] = { x: node.position.x, y: node.position.y };
            }
        }

        positionsRef.current = { ...positionsRef.current, ...positions };
        onPositions(positionsRef.current);
    }

    function linkFrom(sourceId, handle, targetId, position) {
        const sourceKey = keyOf(sourceId);

        if (!drawable || !document || !sourceKey) {
            return;
        }

        if (targetId) {
            const targetKey = keyOf(targetId);

            if (targetKey) {
                onLink({ sourceKey, handle, targetKey, create: false });
            }

            return;
        }

        const targetKey = freshStepKey(document);

        if (position) {
            positionsRef.current = { ...positionsRef.current, [targetKey]: position };
        }

        onLink({ sourceKey, handle, targetKey, create: true });
    }

    return (
        <div className={`flow-canvas ${drawable ? '' : 'editor-diagram--locked'}`}>
            {!drawable ? <p className="editor-banner">Fix the errors in the text to edit the diagram.</p> : null}
            <button
                type="button"
                className="btn flow-canvas__layout"
                onClick={() => {
                    positionsRef.current = {};
                    setArrange((value) => value + 1);
                    onAutoLayout();
                }}
                disabled={!drawable}
            >
                Auto-layout
            </button>
            <ReactFlow
                nodes={nodes}
                edges={edges}
                nodeTypes={nodeTypes}
                nodesDraggable={drawable}
                nodesConnectable={drawable}
                elementsSelectable={drawable}
                connectionRadius={80}
                connectionLineStyle={{ stroke: '#3f3f46', strokeWidth: 2 }}
                onInit={(instance) => {
                    flowRef.current = instance;

                    if (!fitted.current && nodes.length > 0) {
                        fitted.current = true;
                        requestAnimationFrame(() => instance.fitView());
                    }
                }}
                onNodesChange={(changes) => {
                    setNodes((current) => (typeof changes.applyTo === 'function' ? changes.applyTo(current) : current));
                }}
                onNodeDragStop={(_, __, dragged) => {
                    draft(dragged);
                }}
                onNodeClick={(_, node) => {
                    if (drawable && node.data.key && !node.data.ghost) {
                        onSelect(node.data.key);
                    }
                }}
                onPaneClick={() => onSelect(null)}
                onConnect={(connection) => {
                    linkFrom(connection.source, connection.sourceHandle, connection.target, null);
                }}
                onConnectEnd={(event, state) => {
                    if (!state.fromNode || state.toNode) {
                        return;
                    }

                    const target = event.target;

                    if (target instanceof Element && target.closest('.editor-step, .flow-canvas__layout, .react-flow__controls, .react-flow__panel')) {
                        return;
                    }

                    const point = flowRef.current?.screenToFlowPosition({
                        x: 'clientX' in event ? event.clientX : event.changedTouches?.[0]?.clientX ?? 0,
                        y: 'clientY' in event ? event.clientY : event.changedTouches?.[0]?.clientY ?? 0,
                    });
                    const hit = point ? nodes.find((node) => {
                        if (node.id === state.fromNode.id || node.data?.ghost) {
                            return false;
                        }

                        const width = node.measured?.width ?? 220;
                        const height = node.measured?.height ?? 120;

                        return point.x >= node.position.x
                            && point.x <= node.position.x + width
                            && point.y >= node.position.y
                            && point.y <= node.position.y + height;
                    }) : null;

                    if (hit) {
                        linkFrom(state.fromNode.id, state.fromHandle?.id ?? 'next', hit.id, null);

                        return;
                    }

                    linkFrom(
                        state.fromNode.id,
                        state.fromHandle?.id ?? 'next',
                        null,
                        point ? { x: point.x - 20, y: point.y } : null,
                    );
                }}
                isValidConnection={(connection) => connection.source !== connection.target}
            >
                <Controls />
                <Background />
            </ReactFlow>
        </div>
    );
}
