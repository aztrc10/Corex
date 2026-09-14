<script setup lang="ts">
import BaseButton from '@/shared/components/ui/BaseButton.vue'
import BaseModal from '@/shared/components/ui/BaseModal.vue'
import { uid } from '@/shared/utils/uid'

withDefaults(
  defineProps<{
    open: boolean
    title: string
    description?: string
    icon?: string
    confirmLabel?: string
    cancelLabel?: string
    loading?: boolean
  }>(),
  {
    description: '',
    icon: 'bi-trash3',
    confirmLabel: 'Eliminar',
    cancelLabel: 'Cancelar',
    loading: false,
  },
)

const emit = defineEmits<{ confirm: []; close: [] }>()

const headingId = uid('confirm-title')
</script>

<template>
  <BaseModal :open="open" width="sm" :labelled-by="headingId" @close="emit('close')">
    <div class="flex gap-3.5">
      <span
        class="inline-flex h-9.5 w-9.5 shrink-0 items-center justify-center rounded-lg border border-danger/40 bg-danger/10 text-danger"
      >
        <i :class="['bi', icon, 'text-[0.9375rem]']" aria-hidden="true" />
      </span>
      <div class="min-w-0">
        <h2 :id="headingId" class="text-[0.9375rem] font-semibold">{{ title }}</h2>
        <p class="mt-1.5 text-[0.78125rem] leading-relaxed text-on-surface-variant">
          <slot>{{ description }}</slot>
        </p>
      </div>
    </div>

    <template #footer>
      <BaseButton variant="ghost" size="sm" :disabled="loading" @click="emit('close')">
        {{ cancelLabel }}
      </BaseButton>
      <BaseButton variant="danger" size="sm" :loading="loading" @click="emit('confirm')">
        {{ confirmLabel }}
      </BaseButton>
    </template>
  </BaseModal>
</template>
