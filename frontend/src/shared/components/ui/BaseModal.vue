<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'

import { uid } from '@/shared/utils/uid'

const props = withDefaults(
  defineProps<{
    open: boolean
    title?: string
    subtitle?: string
    /** Id of an external heading, for dialogs that render their own title. */
    labelledBy?: string
    /** Renders the subtitle in the monospaced face (endpoints, slugs). */
    subtitleMono?: boolean
    width?: 'sm' | 'md'
    closeOnBackdrop?: boolean
    /** Pins the footer to the bottom of the panel, for a long sheet whose action must stay reachable. */
    stickyFooter?: boolean
  }>(),
  {
    title: '',
    subtitle: '',
    labelledBy: '',
    subtitleMono: false,
    width: 'md',
    closeOnBackdrop: true,
    stickyFooter: false,
  },
)

const emit = defineEmits<{ close: [] }>()

const titleId = uid('modal-title')
const panel = ref<HTMLElement | null>(null)
let restoreFocusTo: HTMLElement | null = null

const FOCUSABLE =
  'a[href],button:not([disabled]),textarea:not([disabled]),input:not([disabled]),select:not([disabled]),[tabindex]:not([tabindex="-1"])'

function focusables(): HTMLElement[] {
  if (!panel.value) return []

  return Array.from(panel.value.querySelectorAll<HTMLElement>(FOCUSABLE)).filter(
    (el) => el.offsetParent !== null,
  )
}

// Esc closes; Tab cycles inside the panel so focus never escapes the dialog.
function onKeydown(event: KeyboardEvent) {
  if (event.key === 'Escape') {
    event.preventDefault()
    emit('close')

    return
  }

  if (event.key !== 'Tab') return

  const items = focusables()
  if (items.length === 0) {
    event.preventDefault()

    return
  }

  const first = items[0]
  const last = items[items.length - 1]
  if (!first || !last) return

  const active = document.activeElement as HTMLElement | null

  if (event.shiftKey && (active === first || !panel.value?.contains(active))) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && active === last) {
    event.preventDefault()
    first.focus()
  }
}

function lock() {
  restoreFocusTo = document.activeElement as HTMLElement | null
  document.body.style.overflow = 'hidden'
  window.addEventListener('keydown', onKeydown)
  nextTick(() => (focusables()[0] ?? panel.value)?.focus())
}

function unlock() {
  document.body.style.overflow = ''
  window.removeEventListener('keydown', onKeydown)
  restoreFocusTo?.focus()
  restoreFocusTo = null
}

watch(
  () => props.open,
  (open) => (open ? lock() : unlock()),
  { immediate: true },
)

onBeforeUnmount(() => {
  if (props.open) unlock()
})

// A fade with a slight grow from 0.96. Scale never pushes the panel past the scrollable backdrop,
// which a slide would, and on phones it grows from the bottom edge the sheet sits on. The classes
// land on the backdrop and reach the panel through the dialog selector; reduced motion keeps only
// the fade.
const FADE = 'transition-opacity duration-200 ease-out'
const HIDDEN = 'opacity-0 motion-safe:[&>[role=dialog]]:scale-[0.96]'
</script>

<template>
  <Teleport to="body">
    <Transition
      :enter-active-class="FADE"
      :enter-from-class="HIDDEN"
      :leave-active-class="FADE"
      :leave-to-class="HIDDEN"
    >
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-canvas/60 p-0 backdrop-blur-[2px] sm:items-center sm:p-6"
        @click.self="closeOnBackdrop && emit('close')"
      >
        <!-- Bottom sheet on phones: an on-screen keyboard cannot push the header out of view. -->
        <div
          ref="panel"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="labelledBy || (title ? titleId : undefined)"
          tabindex="-1"
          class="max-h-[90dvh] w-full overflow-y-auto origin-bottom rounded-t-xl transition-[scale] duration-200 ease-out sm:origin-center border border-hairline bg-surface text-on-surface shadow-[0_18px_50px_rgba(0,0,0,0.25)] outline-none sm:overflow-hidden sm:rounded-lg"
          :class="width === 'sm' ? 'max-w-[26.875rem]' : 'max-w-[29.375rem]'"
        >
          <div
            v-if="title || $slots.header"
            class="flex items-start justify-between gap-4 border-b border-hairline px-5 py-4"
          >
            <slot name="header">
              <div class="min-w-0">
                <h2 :id="titleId" class="text-base font-semibold">{{ title }}</h2>
                <p
                  v-if="subtitle"
                  class="mt-1 text-xs text-on-surface-variant"
                  :class="subtitleMono ? 'break-all font-mono' : ''"
                >
                  {{ subtitle }}
                </p>
              </div>
            </slot>
            <button
              type="button"
              aria-label="Cerrar"
              class="focus-ring -mr-1 -mt-1 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md border border-transparent text-on-surface-variant transition hover:bg-surface-2 hover:text-on-surface sm:h-7 sm:w-7"
              @click="emit('close')"
            >
              <i class="bi bi-x-lg text-xs" aria-hidden="true" />
            </button>
          </div>

          <div class="p-5">
            <slot />
          </div>

          <div
            v-if="$slots.footer"
            class="flex flex-wrap items-center justify-end gap-3 border-t border-hairline bg-surface-2 px-5 py-4"
            :class="
              stickyFooter
                ? 'sticky bottom-0 z-1 bg-surface/90 pb-[max(1rem,env(safe-area-inset-bottom))] backdrop-blur-lg'
                : ''
            "
          >
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
