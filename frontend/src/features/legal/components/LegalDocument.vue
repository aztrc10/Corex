<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted } from 'vue';
import ThemeToggle from '@/shared/components/ui/ThemeToggle.vue';
import type { LegalDocument } from '@/features/legal/data/content';

const props = defineProps<{ document: LegalDocument }>();

const updated = computed(() =>
  new Intl.DateTimeFormat('es', { day: 'numeric', month: 'long', year: 'numeric' }).format(
    new Date(`${props.document.updated}T12:00:00`),
  ),
);

let previousTitle = '';
onMounted(() => {
  previousTitle = window.document.title;
  window.document.title = `${props.document.title} — Corex`;
});
onBeforeUnmount(() => {
  window.document.title = previousTitle;
});
</script>

<template>
  <div class="min-h-dvh bg-canvas text-on-surface">
    <header
      class="mx-auto flex max-w-[680px] items-center justify-between gap-4 px-5 pt-5 pb-2 sm:pt-8"
    >
      <RouterLink
        :to="{ name: 'landing' }"
        aria-label="Corex, volver a la página principal"
        class="focus-ring flex min-h-11 items-center gap-2.5 rounded-md text-[15px] font-semibold"
      >
        <img src="/media/logo.png" alt="" class="size-8 rounded-lg" />
        Corex
      </RouterLink>
      <ThemeToggle size="lg" />
    </header>

    <main id="main-content" class="mx-auto max-w-[680px] px-5 pt-10 pb-16 sm:pt-16">
      <p class="font-mono text-micro tracking-[0.08em] text-primary-signal uppercase">Legal</p>
      <h1 class="mt-4 text-[clamp(32px,7vw,44px)] leading-[1.05] font-semibold tracking-[-0.04em]">
        {{ document.title }}
      </h1>
      <p class="mt-4 max-w-[52ch] text-base leading-relaxed text-on-surface-variant">
        {{ document.summary }}
      </p>
      <p class="mt-3 text-xs text-on-surface-muted">
        Última actualización: <time :datetime="document.updated">{{ updated }}</time>
      </p>

      <div class="mt-10 flex flex-col border-t border-hairline">
        <section
          v-for="section in document.sections"
          :key="section.title"
          class="flex flex-col gap-3 border-b border-hairline py-8"
        >
          <h2 class="text-lg font-semibold tracking-[-0.01em]">{{ section.title }}</h2>
          <p
            v-for="paragraph in section.paragraphs"
            :key="paragraph"
            class="max-w-[62ch] text-[15px] leading-[1.7] text-on-surface-variant"
          >
            {{ paragraph }}
          </p>
          <ul
            v-if="section.items"
            class="flex max-w-[62ch] list-disc flex-col gap-2 pl-5 text-[15px] leading-[1.7] text-on-surface-variant marker:text-primary-signal"
          >
            <li v-for="item in section.items" :key="item">{{ item }}</li>
          </ul>
        </section>
      </div>

      <nav
        class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm"
        aria-label="Documentos legales"
      >
        <RouterLink
          :to="{ name: 'landing' }"
          class="focus-ring inline-flex min-h-11 items-center gap-2 rounded-md font-medium hover:text-primary-signal"
          ><i class="bi bi-arrow-left" aria-hidden="true" />Volver a Corex</RouterLink
        >
        <RouterLink
          :to="{ name: 'privacy' }"
          class="focus-ring inline-flex min-h-11 items-center rounded-md text-on-surface-variant hover:text-on-surface"
          >Aviso de privacidad</RouterLink
        >
        <RouterLink
          :to="{ name: 'terms' }"
          class="focus-ring inline-flex min-h-11 items-center rounded-md text-on-surface-variant hover:text-on-surface"
          >Términos de uso</RouterLink
        >
      </nav>
    </main>
  </div>
</template>
