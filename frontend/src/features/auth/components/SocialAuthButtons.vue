<script setup lang="ts">
defineProps<{ disabled?: boolean }>()
const emit = defineEmits<{ notice: [message: string] }>()

function comingSoon(provider: string) {
  emit('notice', `El registro con ${provider} estará disponible próximamente.`)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <div class="flex flex-row gap-3">
      <button
        type="button"
        :disabled="disabled"
        class="group flex flex-1 items-center justify-center gap-2 rounded-md border border-hairline bg-surface px-4 py-3 text-on-surface transition-[background-color,border-color,scale] duration-150 ease-out enabled:active:scale-[0.96] hover:border-hairline-hover hover:bg-surface-2 disabled:cursor-not-allowed disabled:opacity-60"
        @click="comingSoon('GitHub')"
      >
        <i
          class="bi bi-github text-base text-on-surface-variant transition-colors group-hover:text-on-surface"
        />
        <span class="text-xs font-medium">GitHub</span>
      </button>
      <button
        type="button"
        :disabled="disabled"
        class="group flex flex-1 items-center justify-center gap-2 rounded-md border border-hairline bg-surface px-4 py-3 text-on-surface transition-[background-color,border-color,scale] duration-150 ease-out enabled:active:scale-[0.96] hover:border-hairline-hover hover:bg-surface-2 disabled:cursor-not-allowed disabled:opacity-60"
        @click="comingSoon('Google')"
      >
        <i
          class="bi bi-google text-base text-on-surface-variant transition-colors group-hover:text-on-surface"
        />
        <span class="text-xs font-medium">Google</span>
      </button>
    </div>

    <div class="flex items-center gap-3">
      <div class="h-px flex-1 bg-hairline" />
      <span class="field-label">O regístrate con tu correo</span>
      <div class="h-px flex-1 bg-hairline" />
    </div>
  </div>
</template>
