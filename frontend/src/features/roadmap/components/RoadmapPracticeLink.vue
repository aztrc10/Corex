<script setup lang="ts">
withDefaults(defineProps<{ slug: string; name: string; dense?: boolean }>(), { dense: false })
</script>

<template>
  <!-- Practising a pattern means recording an attempt on one of its problems, so this lands on
       the report form with the problem search already narrowed to this pattern. -->
  <RouterLink
    :to="{ name: 'reports.create', query: { pattern: slug } }"
    class="focus-ring inline-flex w-full items-center justify-center gap-2 border border-white/10 bg-primary font-medium text-on-primary transition-colors duration-200 ease-out hover:bg-primary-hover active:bg-primary-active"
    :class="
      dense
        ? 'min-h-9 rounded-md px-4 py-2 text-[0.8125rem]'
        : 'min-h-12.5 rounded-xl px-4 py-3 text-[0.9375rem] font-semibold'
    "
  >
    {{ dense ? 'Practicar' : 'Practicar ahora' }}
    <span class="sr-only"> {{ name }}</span>
    <i class="bi bi-arrow-right" aria-hidden="true" />
  </RouterLink>
</template>
