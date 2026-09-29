<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{ text: string; accentFrom?: number }>(), {
  accentFrom: Number.POSITIVE_INFINITY,
});
const lines = computed(() => props.text.split('\n'));
</script>

<!-- One mask per authored line, so a line can slide in from below its own edge. The space between
     lines keeps the heading's text readable as one sentence. -->
<template>
  <template v-for="(line, index) in lines" :key="index"
    ><span class="landing-line"
      ><span
        class="landing-line-inner"
        :class="{ 'landing-accent-text': index >= accentFrom }"
        data-line
        >{{ line }}</span
      ></span
    >{{ index < lines.length - 1 ? ' ' : '' }}</template
  >
</template>
