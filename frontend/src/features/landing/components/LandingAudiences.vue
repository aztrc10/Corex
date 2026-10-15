<script setup lang="ts">
import LandingHeadingLines from '@/features/landing/components/LandingHeadingLines.vue';
import { audiences, audiencesTitle } from '@/features/landing/data/content';
import { GOAL_OPTIONS } from '@/features/practice/types/practice';

const rows = audiences.map((audience, index) => ({
  ...audience,
  number: String(index + 1).padStart(2, '0'),
  option: GOAL_OPTIONS.find((option) => option.value === audience.goal)!,
}));
</script>

<template>
  <section id="para-quien" class="landing-audiences" aria-labelledby="audiences-title">
    <div class="landing-section-heading">
      <span class="landing-eyebrow">01 / PARA QUIÉN ES</span
      ><span class="landing-mono">TRES OBJETIVOS, UN MÉTODO</span>
    </div>
    <div class="landing-audiences-heading">
      <h2 id="audiences-title" data-reveal>
        <LandingHeadingLines :text="audiencesTitle" :accent-from="1" />
      </h2>
      <p class="landing-body" data-fade-up>
        Corex no te enseña los temas: te acompaña mientras practicas. Eliges tu objetivo al crear tu
        cuenta y puedes cambiarlo cuando quieras sin perder tu progreso.
      </p>
    </div>
    <ul class="landing-audience-list">
      <li v-for="row in rows" :key="row.goal" class="landing-audience" data-row>
        <span class="landing-audience-index" aria-hidden="true" data-row-item
          ><span class="landing-mono">{{ row.number }}</span
          ><i :class="['bi', row.option.icon]"
        /></span>
        <div class="landing-audience-name" data-row-item>
          <h3>{{ row.option.label }}</h3>
          <p>{{ row.who }}</p>
        </div>
        <ul class="landing-audience-points">
          <li v-for="point in row.points" :key="point" data-row-item>
            <span class="landing-audience-dash" aria-hidden="true">–</span>{{ point }}
          </li>
        </ul>
      </li>
    </ul>
  </section>
</template>
