<script setup lang="ts">
import { computed } from 'vue';
import { COMPACT_FRAME, STAGE_FRAME } from '@/features/landing/utils/memoryCurve';

const props = withDefaults(defineProps<{ compact?: boolean }>(), { compact: false });

type Anchor = 'start' | 'middle' | 'end';
interface Node {
  x: number;
  y: number;
  label: string;
  labelX: number;
  labelY: number;
  anchor: Anchor;
}

// The first node is the pattern being practised; the rest are the ones it connects to.
const stageGraph: { nodes: Node[]; links: [number, number][] } = {
  nodes: [
    { x: 130, y: 110, label: 'Two Pointers', labelX: 146, labelY: 104, anchor: 'start' },
    { x: 320, y: 70, label: 'Sliding Window', labelX: 334, labelY: 60, anchor: 'start' },
    { x: 520, y: 130, label: 'Binary Search', labelX: 508, labelY: 116, anchor: 'end' },
    { x: 240, y: 230, label: 'Hash Map', labelX: 226, labelY: 256, anchor: 'end' },
    { x: 430, y: 260, label: 'BFS / DFS', labelX: 444, labelY: 250, anchor: 'start' },
    { x: 580, y: 300, label: 'Heaps', labelX: 592, labelY: 326, anchor: 'end' },
  ],
  links: [
    [0, 1],
    [1, 2],
    [0, 3],
    [1, 3],
    [3, 4],
    [2, 4],
    [4, 5],
  ],
};
const compactGraph: { nodes: Node[]; links: [number, number][] } = {
  nodes: [
    { x: 40, y: 56, label: 'Two Pointers', labelX: 30, labelY: 82, anchor: 'start' },
    { x: 160, y: 30, label: 'Sliding Window', labelX: 172, labelY: 22, anchor: 'start' },
    { x: 282, y: 70, label: 'Binary Search', labelX: 298, labelY: 96, anchor: 'end' },
    { x: 96, y: 132, label: 'Hash Map', labelX: 84, labelY: 158, anchor: 'middle' },
    { x: 226, y: 150, label: 'BFS / DFS', labelX: 236, labelY: 176, anchor: 'middle' },
  ],
  links: [
    [0, 1],
    [1, 2],
    [0, 3],
    [1, 3],
    [3, 4],
    [2, 4],
  ],
};

const graph = computed(() => (props.compact ? compactGraph : stageGraph));
const frame = computed(() => (props.compact ? COMPACT_FRAME : STAGE_FRAME));
const links = computed(() =>
  graph.value.links.map(([from, to]) => {
    const a = graph.value.nodes[from]!;
    const b = graph.value.nodes[to]!;
    return `M${a.x} ${a.y}L${b.x} ${b.y}`;
  }),
);
</script>

<template>
  <svg
    class="landing-constellation"
    :class="{ 'landing-constellation--compact': compact }"
    :viewBox="`0 0 ${frame.width} ${frame.height}`"
    fill="none"
    aria-hidden="true"
    focusable="false"
  >
    <g class="landing-constellation-links">
      <path v-for="link in links" :key="link" :d="link" pathLength="1" data-cline />
    </g>
    <g class="landing-constellation-nodes">
      <circle
        v-for="(node, index) in graph.nodes"
        :key="node.label"
        :cx="node.x"
        :cy="node.y"
        :r="index === 0 ? (compact ? 6 : 7) : compact ? 5 : 6"
        :class="{ 'landing-constellation-node--current': index === 0 }"
        data-cnode
      />
    </g>
    <g class="landing-constellation-labels">
      <text
        v-for="node in graph.nodes"
        :key="node.label"
        :x="node.labelX"
        :y="node.labelY"
        :text-anchor="node.anchor"
        data-clabel
      >
        {{ node.label }}
      </text>
    </g>
  </svg>
</template>
