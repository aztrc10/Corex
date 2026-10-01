<script setup lang="ts">
const meridians = [48, 96, 132];
const parallels = [-80, 0, 80].map((y) => ({
  y,
  radius: Math.sqrt(140 ** 2 - y ** 2),
}));
</script>

<template>
  <svg viewBox="0 0 720 720" fill="none" class="orbital-map" aria-hidden="true" focusable="false">
    <g class="orbital-rings" data-orbit-rings>
      <ellipse cx="360" cy="360" rx="280" ry="108" transform="rotate(-28 360 360)" />
      <ellipse cx="360" cy="360" rx="256" ry="124" transform="rotate(52 360 360)" />
      <circle cx="168" cy="472" r="5" class="orbital-satellite" />
      <circle cx="568" cy="260" r="5" class="orbital-satellite" />
    </g>
    <circle cx="360" cy="360" r="140" class="orbital-core" />
    <g class="orbital-wire">
      <ellipse v-for="radius in meridians" :key="radius" cx="360" cy="360" :rx="radius" ry="140" />
      <ellipse
        v-for="parallel in parallels"
        :key="parallel.y"
        cx="360"
        :cy="360 + parallel.y"
        :rx="parallel.radius"
        :ry="parallel.radius * 0.13"
      />
    </g>
  </svg>
</template>
