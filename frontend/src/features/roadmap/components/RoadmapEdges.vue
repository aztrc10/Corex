<script setup lang="ts">
export type StyledEdge = {
  d: string
  arrow: string
  /** A CSS color: a `var(--token)` or a `color-mix(...)`, resolved against the active theme. */
  stroke: string
  width: number
  opacity: number
}

defineProps<{ edges: StyledEdge[]; width: number; height: number }>()
</script>

<template>
  <!-- Colors go through `style`, never through SVG presentation attributes: `stroke="var(--x)"`
       does not resolve in any browser and silently falls back to `none`, leaving the whole graph
       without connectors. As a CSS property value, `var()` and `color-mix()` both resolve. -->
  <svg
    aria-hidden="true"
    :width="width"
    :height="height"
    class="pointer-events-none absolute top-0 left-0 overflow-visible"
  >
    <g
      v-for="(edge, index) in edges"
      :key="index"
      :style="{ opacity: edge.opacity }"
      class="transition-opacity duration-200 ease-out"
    >
      <path
        :d="edge.d"
        stroke-linecap="round"
        :style="{ fill: 'none', stroke: edge.stroke, strokeWidth: `${edge.width}px` }"
      />
      <path :d="edge.arrow" :style="{ fill: edge.stroke }" />
    </g>
  </svg>
</template>
