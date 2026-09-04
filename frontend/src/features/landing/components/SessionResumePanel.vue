<script setup lang="ts">
// Presentational "resume session" panel for returning users. No live data.
const week = [true, true, true, false, true, true, true]
</script>

<template>
  <div
    class="glass-panel relative w-full max-w-lg overflow-hidden rounded-xl p-6 shadow-sm dark:shadow-2xl"
  >
    <div
      class="pointer-events-none absolute -right-20 -top-20 hidden h-48 w-48 rounded-full bg-telemetry-cyan/10 blur-2xl dark:block"
    />

    <!-- Header -->
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="glass-well flex h-8 w-8 items-center justify-center rounded-md">
          <i class="bi bi-lightning-charge text-base text-telemetry-cyan" />
        </div>
        <div class="flex flex-col">
          <span class="text-sm font-semibold tracking-tight text-on-surface">Reanudar sesión</span>
          <span class="field-label">Estado de retención</span>
        </div>
      </div>
      <div class="flex items-center gap-1.5 rounded-full border border-primary/30 bg-primary/10 px-2.5 py-1">
        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-telemetry-cyan" />
        <span class="text-[10px] font-medium text-primary">Sesión activa</span>
      </div>
    </div>

    <!-- Weekly streak track -->
    <div class="glass-well mt-5 w-full rounded-md p-4">
      <div class="mb-3 flex items-center justify-between text-[10px] text-on-surface-variant">
        <span class="field-label">Racha semanal</span>
        <span class="tabular font-mono text-[11px] text-telemetry-cyan">6 / 7 días</span>
      </div>
      <div class="grid grid-cols-7 gap-1.5">
        <div
          v-for="(active, i) in week"
          :key="i"
          class="h-8 rounded-sm border"
          :class="
            active
              ? 'border-primary/40 bg-primary/25'
              : 'border-hairline bg-surface-3/50'
          "
        />
      </div>
      <div class="mt-2 flex items-center justify-between text-[10px] text-on-surface-variant opacity-75">
        <span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span><span>Dom</span>
      </div>
    </div>

    <!-- Metric cards -->
    <div class="mt-5 grid grid-cols-3 gap-3.5">
      <div class="glass-well flex flex-col gap-1 rounded-md p-3.5">
        <span class="field-label">Racha</span>
        <div class="flex items-baseline gap-1">
          <span class="tabular font-mono text-xl font-semibold text-telemetry-cyan">12</span>
          <span class="text-[10px] text-on-surface-variant">días</span>
        </div>
      </div>
      <div class="glass-well flex flex-col gap-1 rounded-md p-3.5">
        <span class="field-label">Repasos hoy</span>
        <div class="flex items-baseline gap-1">
          <span class="tabular font-mono text-xl font-semibold text-on-surface">8</span>
          <span class="text-[10px] text-on-surface-variant">pendientes</span>
        </div>
      </div>
      <div class="glass-well flex flex-col gap-1 rounded-md p-3.5">
        <span class="field-label">Retención</span>
        <div class="flex items-baseline gap-1">
          <span class="tabular font-mono text-xl font-semibold text-telemetry-cyan">91.4%</span>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="mt-5 flex items-center justify-between border-t border-hairline pt-3 text-on-surface-variant">
      <div class="flex items-center gap-1.5">
        <i class="bi bi-clock-history text-xs text-telemetry-cyan" />
        <span class="text-[10px]">Inicia sesión para retomar donde lo dejaste</span>
      </div>
      <span class="tabular font-mono text-[11px] text-primary-accent">R(t) = 0.914</span>
    </div>
  </div>
</template>
