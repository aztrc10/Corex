<script setup lang="ts">
import BaseBadge from '@/shared/components/ui/BaseBadge.vue';
import RetentionBar from '@/shared/components/ui/RetentionBar.vue';
import { RESULT_ICON, RESULT_LABEL } from '@/shared/utils/memory';
import { heroPanel, roadmapSample } from '@/features/landing/data/content';
import type { ReportResult } from 'types/memory';

export type PreviewView = 'panel' | 'challenge' | 'report' | 'roadmap';
defineProps<{ view: PreviewView }>();

const outcomes: ReportResult[] = ['failed', 'hinted', 'solved', 'easy_solved'];
</script>

<!-- Illustrative screens of Corex. The static markup is the final state (a result already chosen,
     meters full), so it reads correctly without motion; the landing motion rewinds and replays it. -->
<template>
  <figure class="landing-preview" :class="`landing-preview--${view}`">
    <!-- The top bar names the figure: an illustrative Corex screen, not live data. -->
    <figcaption class="landing-preview-top">
      <span class="landing-wordmark">corex<span class="landing-brand-dot">.</span></span>
      <span v-if="view === 'panel'" class="landing-mono landing-preview-context">PANEL · HOY</span>
      <BaseBadge size="xs">Ejemplo ilustrativo</BaseBadge>
    </figcaption>

    <div v-if="view === 'panel'" class="landing-preview-body landing-panel">
      <div class="landing-preview-row landing-panel-next">
        <i class="bi bi-calendar2-check landing-accent-text" aria-hidden="true" />
        <span class="landing-preview-row-text"
          ><span>Próximo repaso</span><strong>{{ heroPanel.nextReview }} · Mañana</strong></span
        >
        <i class="bi bi-arrow-right" aria-hidden="true" />
      </div>
      <div class="landing-well landing-panel-average">
        <div class="landing-panel-figure">
          <span class="field-label">Retención media</span>
          <span class="landing-metric tabular"
            >{{ heroPanel.averageRetention }}<span class="landing-metric-unit">%</span></span
          >
          <span class="landing-panel-note">Estimada con FSRS</span>
        </div>
        <svg class="landing-panel-chart" viewBox="0 0 300 110" fill="none" focusable="false">
          <path d="M0 60H300M0 100H300" class="landing-panel-grid" />
          <path
            d="M0 92C40 84 62 44 100 50S160 74 192 54 256 20 300 22"
            class="landing-panel-line"
            pathLength="1"
            data-hero-chart
          />
        </svg>
      </div>
      <div class="landing-well landing-panel-patterns">
        <span class="field-label">Memoria por patrón</span>
        <div
          v-for="pattern in heroPanel.patterns"
          :key="pattern.name"
          class="landing-meter-row"
          :class="{ 'landing-desktop-only': 'desktopOnly' in pattern }"
        >
          <span>{{ pattern.name }}</span>
          <RetentionBar
            :retention="pattern.retention"
            tone="telemetry"
            :animate="false"
            data-meter
          />
          <span class="landing-meter-value tabular"
            >{{ Math.round(pattern.retention * 100) }}%</span
          >
        </div>
      </div>
    </div>

    <div v-else-if="view === 'challenge'" class="landing-preview-body">
      <span class="landing-mono landing-preview-kicker">TU SIGUIENTE DESAFÍO</span>
      <span class="landing-preview-icon landing-desktop-only"
        ><i class="bi bi-code-slash" aria-hidden="true"
      /></span>
      <div class="landing-preview-tags">
        <BaseBadge size="xs">Two Pointers</BaseBadge><BaseBadge size="xs">Media</BaseBadge>
      </div>
      <p class="landing-preview-title">Container With<br />Most Water</p>
      <p class="landing-preview-text">Un problema. Una idea que puedes volver a utilizar.</p>
      <div class="landing-preview-row">
        <span>Resuelve en tu entorno</span
        ><i class="bi bi-arrow-up-right landing-accent-text" aria-hidden="true" />
      </div>
      <p class="landing-preview-foot landing-mono landing-desktop-only">
        <span class="landing-dot" />TU PRÁCTICA SIGUE SIENDO TUYA
      </p>
    </div>

    <div v-else-if="view === 'report'" class="landing-preview-body">
      <span class="landing-mono landing-preview-kicker">REGISTRAR INTENTO</span>
      <p class="landing-preview-title">¿Cómo te fue?</p>
      <p class="landing-preview-text">Two Pointers · Container With Most Water</p>
      <div class="landing-outcomes">
        <span
          v-for="outcome in outcomes"
          :key="outcome"
          class="landing-outcome"
          :class="{ 'landing-outcome--selected': outcome === 'solved' }"
          :data-pick="outcome === 'solved' ? '' : undefined"
          ><i :class="['bi', RESULT_ICON[outcome]]" aria-hidden="true" />{{ RESULT_LABEL[outcome]
          }}<i
            v-if="outcome === 'solved'"
            class="bi bi-check-circle-fill landing-outcome-check"
            aria-hidden="true"
            data-pick-check
        /></span>
      </div>
      <p class="landing-preview-foot landing-mono landing-desktop-only">
        <span class="landing-dot" />CADA INTENTO APORTA CONTEXTO
      </p>
    </div>

    <div v-else class="landing-preview-body">
      <span class="landing-mono landing-preview-kicker">TU PRÁCTICA, CON DIRECCIÓN</span>
      <p class="landing-preview-title">Un próximo paso.<br />Siempre a la vista.</p>
      <div class="landing-preview-row">
        <i class="bi bi-calendar2-check landing-accent-text" aria-hidden="true" />
        <span class="landing-preview-row-text"
          ><strong>Two Pointers</strong><span>Próximo repaso programado</span></span
        >
        <i class="bi bi-arrow-right landing-desktop-only" aria-hidden="true" />
      </div>
      <ul class="landing-roadmap">
        <li v-for="item in roadmapSample" :key="item.name">
          <span
            class="landing-roadmap-node"
            :class="{ 'landing-roadmap-node--open': !item.practiced }"
          /><strong>{{ item.name }}</strong
          ><span>{{ item.status }}</span>
        </li>
      </ul>
      <p class="landing-preview-foot landing-mono landing-desktop-only">
        <span class="landing-dot" />UN MAPA DE LO QUE VAS CONSTRUYENDO
      </p>
    </div>
  </figure>
</template>
