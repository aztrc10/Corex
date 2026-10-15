<script setup lang="ts">
import BaseBadge from '@/shared/components/ui/BaseBadge.vue';
import LandingHeadingLines from '@/features/landing/components/LandingHeadingLines.vue';
import RetentionDiagram from '@/features/landing/components/RetentionDiagram.vue';
import PatternConstellation from '@/features/landing/components/PatternConstellation.vue';
import { memoryChapters } from '@/features/landing/data/content';

const first = memoryChapters[0]!;
</script>

<!-- Each chapter carries its own chart (stacked reading, phones, reduced motion). The stage on the
     right exists only for the pinned desktop sequence, which plays all three on one chart. -->
<template>
  <section
    id="el-metodo"
    class="landing-memory"
    aria-label="El método: de resolver a recordar"
    data-memory
  >
    <div class="landing-section-heading">
      <span class="landing-eyebrow">03 / EL MÉTODO</span
      ><span class="landing-mono">LA MEMORIA NO ES ESTÁTICA</span>
    </div>
    <div class="landing-memory-layout">
      <div class="landing-memory-copy">
        <div class="landing-rails" aria-hidden="true">
          <div v-for="chapter in memoryChapters" :key="chapter.id" class="landing-rail">
            <span class="landing-mono">{{ chapter.number }}</span>
            <span class="landing-rail-track"><span data-rail /></span>
          </div>
        </div>
        <div class="landing-chapters">
          <article
            v-for="chapter in memoryChapters"
            :key="chapter.id"
            class="landing-chapter"
            :data-chart-label="chapter.chartLabel"
            :data-chart-badge="chapter.chartBadge"
            data-chapter
          >
            <span class="landing-chapter-index landing-mono"
              >{{ chapter.number }} <span>/ 03</span></span
            >
            <p class="landing-eyebrow" data-chapter-fade>{{ chapter.eyebrow }}</p>
            <h2 data-chapter-title><LandingHeadingLines :text="chapter.title" /></h2>
            <p class="landing-body" data-chapter-fade>{{ chapter.description }}</p>
            <div
              class="landing-chart-card landing-chapter-visual"
              aria-hidden="true"
              data-chapter-visual
            >
              <div class="landing-chart-head">
                <span class="field-label">{{ chapter.chartLabel }}</span
                ><BaseBadge size="xs">{{ chapter.chartBadge }}</BaseBadge>
              </div>
              <PatternConstellation v-if="chapter.id === 'retained'" compact />
              <RetentionDiagram
                v-else
                :curves="chapter.id === 'review' ? 'review' : 'forget'"
                compact
              />
            </div>
            <p class="landing-chapter-note" data-chapter-fade>
              <span class="landing-dot" />{{ chapter.footnote }}
            </p>
          </article>
        </div>
      </div>
      <div class="landing-chart-card landing-memory-stage" aria-hidden="true" data-memory-stage>
        <div class="landing-chart-head">
          <div class="landing-readout">
            <span class="field-label" data-readout-label>{{ first.chartLabel }}</span>
            <span class="landing-metric tabular"
              ><span data-readout>100</span
              ><span class="landing-metric-unit" data-readout-unit>%</span></span
            >
          </div>
          <BaseBadge size="xs"
            ><span data-readout-badge>{{ first.chartBadge }}</span></BaseBadge
          >
        </div>
        <div class="landing-memory-canvas">
          <RetentionDiagram curves="all" />
          <PatternConstellation />
        </div>
      </div>
    </div>
  </section>
</template>
