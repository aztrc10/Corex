<script setup lang="ts">
/**
 * Swaps keyed content without a height jump: both versions share one grid cell, the outgoing one
 * only fades in place, and the incoming one rises in once the side panels are halfway across.
 * `form` and `panel` follow the login ⇄ register swap; `step` is the quicker in-flow change.
 */
withDefaults(defineProps<{ stage?: 'form' | 'panel' | 'step' }>(), { stage: 'form' })

const enterActive: Record<string, string> = {
  form: '[transition:opacity_420ms_ease-out_300ms,translate_560ms_cubic-bezier(.2,.8,.2,1)_300ms]',
  panel: '[transition:opacity_420ms_ease-out_340ms,translate_560ms_cubic-bezier(.2,.8,.2,1)_340ms]',
  step: '[transition:opacity_420ms_ease-out_100ms,translate_560ms_cubic-bezier(.2,.8,.2,1)_100ms]',
}

const enterFrom: Record<string, string> = {
  form: 'opacity-0 translate-y-2',
  panel: 'opacity-0 translate-y-3',
  step: 'opacity-0 translate-y-2',
}
</script>

<template>
  <div class="grid items-start *:[grid-area:1/1]">
    <Transition
      :enter-active-class="`${enterActive[stage]} motion-reduce:[transition:none]`"
      :enter-from-class="enterFrom[stage]"
      leave-active-class="pointer-events-none transition-opacity duration-200 ease-out motion-reduce:transition-none"
      leave-to-class="opacity-0"
    >
      <slot />
    </Transition>
  </div>
</template>
