<script setup lang="ts">
// Presentational FSRS retention chart. No live data.
</script>

<template>
  <div
    class="relative w-full max-w-lg overflow-hidden rounded-xl border border-hairline bg-surface p-6 shadow-sm dark:bg-surface/80 dark:shadow-2xl dark:backdrop-blur-md"
  >
    <div
      class="pointer-events-none absolute -right-20 -top-20 hidden h-48 w-48 rounded-full bg-telemetry-cyan/10 blur-2xl dark:block"
    />

    <!-- Header -->
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="flex h-8 w-8 items-center justify-center rounded-md border border-hairline bg-surface-3">
          <i class="bi bi-activity text-base text-primary" />
        </div>
        <div class="flex flex-col">
          <span class="text-sm font-semibold tracking-tight text-on-surface">Modelo de Decaimiento FSRS</span>
          <span class="field-label">Curva de Retención Estimada</span>
        </div>
      </div>
      <div class="flex items-center gap-1.5 rounded-full border border-hairline bg-surface-3 px-2.5 py-1">
        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-telemetry-emerald" />
        <span class="text-[10px] font-medium text-telemetry-emerald">Telemetría Activa</span>
      </div>
    </div>

    <!-- Graph -->
    <div class="relative mt-5 w-full overflow-hidden rounded-md border border-hairline bg-surface-2 p-4">
      <div class="mb-2 flex items-center justify-between text-[10px] text-on-surface-variant">
        <div class="flex items-center gap-4">
          <span class="flex items-center gap-1.5">
            <span class="inline-block h-0.5 w-2 rounded-full bg-primary" />
            <span class="text-primary-accent">FSRS Estabilizado</span>
          </span>
          <span class="flex items-center gap-1.5">
            <span class="inline-block h-0.5 w-2 rounded-full bg-telemetry-coral opacity-80" />
            <span>Decaimiento Natural</span>
          </span>
        </div>
        <span class="tabular font-mono text-[11px] text-primary-accent">R(t) = 0.942</span>
      </div>

      <div class="relative h-44 w-full">
        <svg class="h-full w-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 400 180">
          <defs>
            <linearGradient id="fsrsGlowGrad" x1="0%" x2="0%" y1="0%" y2="100%">
              <stop offset="0%" stop-color="#0066fe" stop-opacity="0.3" />
              <stop offset="100%" stop-color="#0066fe" stop-opacity="0.0" />
            </linearGradient>
            <linearGradient id="decayGrad" x1="0%" x2="0%" y1="0%" y2="100%">
              <stop offset="0%" stop-color="#FFAA81" stop-opacity="0.15" />
              <stop offset="100%" stop-color="#FFAA81" stop-opacity="0.0" />
            </linearGradient>
          </defs>
          <line opacity="0.12" stroke="#8c90a0" stroke-dasharray="3,3" x1="0" x2="400" y1="30" y2="30" />
          <line opacity="0.12" stroke="#8c90a0" stroke-dasharray="3,3" x1="0" x2="400" y1="75" y2="75" />
          <line opacity="0.12" stroke="#8c90a0" stroke-dasharray="3,3" x1="0" x2="400" y1="120" y2="120" />
          <line opacity="0.12" stroke="#8c90a0" stroke-dasharray="3,3" x1="0" x2="400" y1="165" y2="165" />
          <line opacity="0.3" stroke="#0066fe" stroke-dasharray="2,4" x1="190" x2="190" y1="10" y2="170" />
          <path class="fsrs-area" d="M 0,40 Q 90,65 190,135 Q 260,160 400,172 L 400,180 L 0,180 Z" fill="url(#decayGrad)" />
          <path class="fsrs-flow" d="M 0,40 Q 90,65 190,135 Q 260,160 400,172" fill="none" opacity="0.75" stroke="#FFAA81" stroke-dasharray="4,3" stroke-width="1.8" />
          <path class="fsrs-area" d="M 0,40 Q 90,60 190,75 L 190,45 Q 280,55 400,68 L 400,180 L 0,180 Z" fill="url(#fsrsGlowGrad)" />
          <path class="fsrs-line fsrs-glow" pathLength="1" d="M 0,40 Q 90,60 190,75 L 190,45 Q 280,55 400,68" fill="none" stroke="#0066fe" stroke-width="1.8" />
        </svg>
      </div>

      <div class="mt-1 flex items-center justify-between border-t border-hairline pt-2 text-[10px] text-on-surface-variant opacity-75">
        <span>Día 0 (Aprendizaje)</span>
        <span>Día 3.5 (Intervención)</span>
        <span>Día 14 (Retención)</span>
      </div>
    </div>

    <!-- Metric cards -->
    <div class="mt-5 grid grid-cols-2 gap-3.5">
      <div class="flex flex-col gap-1 rounded-md border border-hairline bg-surface-3 p-3.5">
        <span class="field-label">Retención actual</span>
        <div class="flex items-baseline gap-2">
          <span class="tabular font-mono text-xl font-semibold text-telemetry-emerald">94.2%</span>
          <span class="text-[10px] text-telemetry-emerald">Obj. 90%</span>
        </div>
      </div>
      <div class="flex flex-col gap-1 rounded-md border border-hairline bg-surface-3 p-3.5">
        <span class="field-label">Intervalo óptimo</span>
        <div class="flex items-baseline gap-2">
          <span class="tabular font-mono text-xl font-semibold text-on-surface">3.5 d</span>
          <span class="text-[10px] text-telemetry-coral">Próxima sesión</span>
        </div>
      </div>
    </div>

    <div class="mt-5 flex items-center justify-between border-t border-hairline pt-3 text-on-surface-variant">
      <div class="flex items-center gap-1.5">
        <i class="bi bi-stars text-xs text-telemetry-cyan" />
        <span class="text-[10px]">Recalculado con FSRS en cada sesión de práctica</span>
      </div>
      <span class="tabular font-mono text-[11px] text-primary-accent">R(t) = 0.942</span>
    </div>
  </div>
</template>
