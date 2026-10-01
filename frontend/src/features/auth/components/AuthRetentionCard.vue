<!-- Illustrative marketing chart, not the visitor's data: hidden from assistive tech. -->
<template>
  <div
    aria-hidden="true"
    class="flex flex-col gap-3 rounded-xl border border-hairline bg-white px-5 pt-[18px] pb-3.5 shadow-[0_24px_48px_-24px_rgba(11,28,48,0.16)] dark:bg-surface dark:shadow-[0_24px_48px_-24px_rgba(0,0,0,0.6)]"
  >
    <div class="flex items-baseline justify-between">
      <span class="text-[13px] text-on-surface-variant">Recuerdo hoy</span>
      <span class="text-[22px] font-semibold tabular-nums text-warning">87%</span>
    </div>
    <svg viewBox="0 0 360 132" class="block h-auto w-full" focusable="false">
      <line
        x1="0"
        y1="56"
        x2="360"
        y2="56"
        class="stroke-on-surface/30 dark:stroke-white/20"
        stroke-dasharray="4 4"
      />
      <text x="360" y="48" text-anchor="end" font-size="13" class="fill-on-surface-muted">90%</text>
      <path d="M8 14 C 90 48, 180 72, 270 84 L270 112 L8 112 Z" class="fill-telemetry-cyan/12" />
      <line x1="0" y1="112" x2="360" y2="112" class="stroke-hairline" />
      <path
        d="M8 14 C 90 48, 180 72, 270 84"
        fill="none"
        stroke-width="2.5"
        stroke-linecap="round"
        class="stroke-telemetry-cyan"
      />
      <path
        d="M270 84 L352 96"
        fill="none"
        stroke-width="2.5"
        stroke-dasharray="5 5"
        opacity="0.6"
        class="stroke-telemetry-cyan"
      />
      <circle
        cx="8"
        cy="14"
        r="4.5"
        stroke-width="2.5"
        class="fill-white stroke-telemetry-cyan dark:fill-surface"
      />
      <circle cx="270" cy="84" r="4" class="fill-telemetry-cyan" />
      <text x="270" y="130" text-anchor="middle" font-size="13" class="fill-on-surface-muted">
        hoy
      </text>
    </svg>
  </div>
</template>
