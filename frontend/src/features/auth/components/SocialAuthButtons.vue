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
  <!-- The same compact row on both screens, after the main action: the providers are not live
       yet, so they never sit above the form that actually works. -->
  <div class="flex items-center justify-center gap-3">
    <span class="text-xs text-on-surface-muted">
      {{ mode === 'login' ? 'o entra con' : 'o regístrate con' }}
    </span>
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
</template>
