<script setup lang="ts">
import BaseButton from '@/shared/components/ui/BaseButton.vue'

withDefaults(defineProps<{ disabled?: boolean; mode?: 'login' | 'register' }>(), {
  mode: 'register',
})
const emit = defineEmits<{ notice: [message: string] }>()

const providers = [
  { name: 'GitHub', icon: 'bi-github' },
  { name: 'Google', icon: 'bi-google' },
]

function comingSoon(provider: string) {
  emit('notice', `El acceso con ${provider} estará disponible próximamente.`)
}
</script>

<template>
  <div v-if="mode === 'login'" class="flex items-center justify-center gap-3">
    <span class="text-xs text-on-surface-muted">o entra con</span>
    <BaseButton
      v-for="provider in providers"
      :key="provider.name"
      variant="secondary"
      size="lg"
      icon-only
      :icon="provider.icon"
      :label="provider.name"
      :disabled="disabled"
      @click="comingSoon(provider.name)"
    />
  </div>

  <div v-else class="flex flex-col gap-6">
    <div class="flex flex-col gap-2.5">
      <BaseButton
        v-for="provider in providers"
        :key="provider.name"
        variant="secondary"
        size="lg"
        block
        :icon="provider.icon"
        icon-position="leading"
        :disabled="disabled"
        @click="comingSoon(provider.name)"
        >Continuar con {{ provider.name }}</BaseButton
      >
    </div>
    <div class="flex items-center gap-3">
      <span class="h-px flex-1 bg-hairline" aria-hidden="true" />
      <span class="text-xs text-on-surface-muted">o regístrate con tu correo</span>
      <span class="h-px flex-1 bg-hairline" aria-hidden="true" />
    </div>
  </div>
</template>
