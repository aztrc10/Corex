<script setup lang="ts">
import { useToastStore, type Toast } from '@/shared/composables/useToast'
import AppToastItem from './AppToastItem.vue'

const store = useToastStore()

function dismiss(toast: Toast) {
  store.remove(toast.id)
}
</script>

<template>
  <Teleport to="body">
    <div
      aria-live="polite"
      aria-relevant="additions removals"
      class="pointer-events-none fixed inset-x-4 bottom-20 z-60 flex flex-col-reverse gap-2.5 md:inset-x-auto md:right-4 md:bottom-4"
    >
      <TransitionGroup
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="translate-y-2 opacity-0"
      >
        <AppToastItem
          v-for="toast in store.toasts"
          :key="toast.id"
          :toast="toast"
          @dismiss="dismiss(toast)"
        />
      </TransitionGroup>
    </div>
  </Teleport>
</template>
