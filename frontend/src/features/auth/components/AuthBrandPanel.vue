<script setup lang="ts">
import AuthCrossfade from '@/features/auth/components/AuthCrossfade.vue'
import AuthRetentionCard from '@/features/auth/components/AuthRetentionCard.vue'

export type AuthPanel = 'login' | 'register' | 'recovery'

defineProps<{ mode: AuthPanel }>()

const benefits = [
  {
    icon: 'bi-calendar2-check',
    title: 'Repasos en el momento justo',
    text: 'Cada patrón vuelve cuando tu recuerdo está por bajar del 90%.',
  },
  {
    icon: 'bi-graph-down-arrow',
    title: 'Retención medible',
    text: 'Ve cuánto recuerdas de cada patrón, día a día.',
  },
  {
    icon: 'bi-bullseye',
    title: 'Para tu objetivo',
    text: 'Entrevistas, competitiva o mejorar tu lógica: lo eliges al empezar.',
  },
]

/**
 * Login and register put the panel's headline level with the form's: both start from the same
 * line (`--spacing-auth-anchor`), so swapping modes never moves either column up or down. The
 * 36px is what the form column places above its own headline that this panel does not have (the
 * mode tabs and their margin, less this panel's header and padding), measured in the browser.
 */
const ALIGN_WITH_FORM = 'self-start pt-[calc(var(--spacing-auth-anchor)+36px)]'

const steps = [
  { title: 'Escribe tu correo', text: 'El de tu cuenta de Corex.' },
  { title: 'Abre el enlace', text: 'Te llega en unos minutos.' },
  { title: 'Crea una contraseña nueva', text: 'Y vuelves justo donde lo dejaste.' },
]
</script>

<template>
  <aside
    class="sticky top-0 hidden h-dvh min-h-[560px] flex-col justify-between overflow-hidden bg-panel px-12 pt-8 pb-7 split:flex"
    aria-label="Acerca de Corex"
  >
    <div class="auth-grid pointer-events-none absolute inset-0" aria-hidden="true" />
    <div
      class="pointer-events-none absolute -bottom-40 -left-30 size-[520px] rounded-full bg-primary/15 blur-[120px]"
      aria-hidden="true"
    />

    <RouterLink
      :to="{ name: 'landing' }"
      aria-label="Corex, volver a la página principal"
      class="focus-ring relative flex items-center gap-3 self-start rounded-md text-base font-semibold tracking-[-0.01em] text-on-surface"
    >
      <img src="/media/logo.png" alt="" class="size-9 rounded-lg" />
      Corex
    </RouterLink>

    <div class="relative flex min-h-0 flex-1 flex-col py-6">
      <AuthCrossfade stage="panel" class="mx-auto w-full max-w-[420px] flex-1">
        <div v-if="mode === 'login'" key="login" :class="['flex flex-col gap-5', ALIGN_WITH_FORM]">
          <h2
            class="text-[30px] leading-[1.12] font-semibold tracking-[-0.025em] text-on-surface dark:text-white"
          >
            Tu memoria, al día.
          </h2>
          <AuthRetentionCard />
        </div>

        <div
          v-else-if="mode === 'register'"
          key="register"
          :class="['flex flex-col gap-6', ALIGN_WITH_FORM]"
        >
          <div class="flex flex-col gap-2.5">
            <h2
              class="text-[30px] leading-[1.12] font-semibold tracking-[-0.025em] text-on-surface dark:text-white"
            >
              Vence la curva del olvido.
            </h2>
            <p class="text-[15px] leading-relaxed text-on-surface-variant">
              Corex agenda el repaso de cada patrón justo antes de que lo olvides y te muestra
              cuánto recuerdas.
            </p>
          </div>
          <ul class="flex flex-col gap-4">
            <li v-for="benefit in benefits" :key="benefit.title" class="flex items-start gap-3.5">
              <span
                class="grid size-9 shrink-0 place-items-center rounded-[9px] bg-on-surface/5 text-base text-primary-signal"
                aria-hidden="true"
                ><i :class="['bi', benefit.icon]"
              /></span>
              <div class="flex flex-col gap-0.5">
                <span class="text-sm font-semibold text-on-surface dark:text-white">{{
                  benefit.title
                }}</span>
                <span class="text-[13px] leading-normal text-on-surface-variant">{{
                  benefit.text
                }}</span>
              </div>
            </li>
          </ul>
        </div>

        <!-- Starts level with the form: its top offset minus what this panel already adds
             above (pt-8 + py-6) over the form column's own padding (py-6). -->
        <div
          v-else
          key="recovery"
          class="flex flex-col gap-7 self-start pt-[calc(var(--spacing-auth-top)-32px)]"
        >
          <div class="flex flex-col gap-2.5">
            <h2
              class="text-[30px] leading-[1.12] font-semibold tracking-[-0.025em] text-on-surface dark:text-white"
            >
              Recupera el acceso en minutos.
            </h2>
            <p class="text-[15px] leading-relaxed text-on-surface-variant">
              Tus repasos, tu historial y tu retención se conservan.
            </p>
          </div>
          <ol class="relative flex flex-col gap-6">
            <span
              class="absolute inset-y-8 left-[15.5px] w-px bg-hairline-hover"
              aria-hidden="true"
            />
            <li
              v-for="(step, index) in steps"
              :key="step.title"
              class="relative flex items-start gap-4"
              :aria-current="index === 0 ? 'step' : undefined"
            >
              <span
                class="grid size-8 shrink-0 place-items-center rounded-full font-mono text-[13px] font-semibold"
                :class="
                  index === 0
                    ? 'bg-primary text-white ring-4 ring-primary/20'
                    : 'border border-hairline-hover bg-field text-on-surface-variant'
                "
                aria-hidden="true"
                >{{ index + 1 }}</span
              >
              <div class="flex flex-col gap-0.5 pt-[5px]">
                <span class="text-sm font-semibold text-on-surface dark:text-white">{{
                  step.title
                }}</span>
                <span class="text-[13px] leading-normal text-on-surface-variant">{{
                  step.text
                }}</span>
              </div>
            </li>
          </ol>
        </div>
      </AuthCrossfade>
    </div>

    <span class="relative text-[11px] text-on-surface-muted">© 2026 Corex</span>
  </aside>
</template>
