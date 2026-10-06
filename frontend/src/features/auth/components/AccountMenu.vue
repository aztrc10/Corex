<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { useRouter } from 'vue-router'
import { onClickOutside } from '@vueuse/core'

import BaseButton from '@/shared/components/ui/BaseButton.vue'
import { uid } from '@/shared/utils/uid'
import { useAuthStore } from '@/features/auth/stores/authStore'

const router = useRouter()
const store = useAuthStore()

const triggerId = uid('account-trigger')
const menuId = uid('account-menu')

const open = ref(false)
const signingOut = ref(false)
const root = ref<HTMLElement | null>(null)
const trigger = ref<InstanceType<typeof BaseButton> | null>(null)
const menu = ref<HTMLElement | null>(null)

const accountRoute = computed(() => ({
  name: store.user?.role === 'admin' ? 'admin.account' : 'account',
}))

function items(): HTMLElement[] {
  return Array.from(menu.value?.querySelectorAll<HTMLElement>('[role="menuitem"]') ?? [])
}

async function show(focus: 'first' | 'last') {
  open.value = true
  await nextTick()
  const all = items()
  all[focus === 'first' ? 0 : all.length - 1]?.focus()
}

function close(restoreFocus: boolean) {
  open.value = false
  if (restoreFocus) (trigger.value?.$el as HTMLElement | undefined)?.focus()
}

function onTriggerKeydown(event: KeyboardEvent) {
  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault()
    show(event.key === 'ArrowDown' ? 'first' : 'last')
  }
}

function toggle() {
  if (open.value) close(false)
  else show('first')
}

function onMenuKeydown(event: KeyboardEvent) {
  const all = items()
  const current = all.indexOf(document.activeElement as HTMLElement)
  const moveTo = (index: number) => all[(index + all.length) % all.length]?.focus()

  switch (event.key) {
    case 'ArrowDown':
      event.preventDefault()
      moveTo(current + 1)
      break
    case 'ArrowUp':
      event.preventDefault()
      moveTo(current - 1)
      break
    case 'Home':
      event.preventDefault()
      moveTo(0)
      break
    case 'End':
      event.preventDefault()
      moveTo(all.length - 1)
      break
    case 'Escape':
      event.preventDefault()
      close(true)
      break
    case 'Tab':
      close(false)
      break
  }
}

onClickOutside(root, () => {
  if (open.value) close(false)
})

async function signOut() {
  signingOut.value = true
  // The store clears the local session even if the API call fails.
  await store.logout()
  signingOut.value = false
  close(false)
  router.push({ name: 'login' })
}
</script>

<template>
  <div ref="root" class="relative">
    <BaseButton
      :id="triggerId"
      ref="trigger"
      variant="quiet"
      icon="bi-person-circle"
      icon-only
      label="Mi cuenta"
      aria-haspopup="menu"
      :aria-expanded="open"
      :aria-controls="open ? menuId : undefined"
      @click="toggle"
      @keydown="onTriggerKeydown"
    />

    <Transition
      enter-active-class="transition-[opacity,scale] duration-150 ease-out motion-reduce:transition-none"
      enter-from-class="scale-95 opacity-0"
      leave-active-class="transition-[opacity,scale] duration-100 ease-in motion-reduce:transition-none"
      leave-to-class="scale-95 opacity-0"
    >
      <!-- Floats over the page, so it is the one surface here with a shadow. -->
      <div
        v-if="open"
        class="absolute top-full right-0 z-30 mt-2 w-60 origin-top-right rounded-lg border border-hairline bg-surface shadow-[0_10px_30px_rgba(0,0,0,0.18)]"
      >
        <div v-if="store.user" class="border-b border-hairline px-4 py-3">
          <p class="truncate text-sm font-semibold text-on-surface">{{ store.user.name }}</p>
          <p class="truncate text-xs text-on-surface-variant">{{ store.user.email }}</p>
        </div>
        <div
          :id="menuId"
          ref="menu"
          role="menu"
          :aria-labelledby="triggerId"
          class="flex flex-col p-1"
          @keydown="onMenuKeydown"
        >
          <RouterLink
            :to="accountRoute"
            role="menuitem"
            tabindex="-1"
            class="focus-ring flex min-h-11 items-center gap-3 rounded-md px-3 text-sm text-on-surface hover:bg-on-surface/5 focus-visible:bg-on-surface/5 sm:min-h-9"
            @click="close(false)"
          >
            <i class="bi bi-person text-on-surface-variant" aria-hidden="true" />
            Mi cuenta
          </RouterLink>
          <button
            type="button"
            role="menuitem"
            tabindex="-1"
            class="focus-ring flex min-h-11 items-center gap-3 rounded-md px-3 text-left text-sm text-danger hover:bg-danger/10 focus-visible:bg-danger/10 disabled:opacity-60 sm:min-h-9"
            :disabled="signingOut"
            @click="signOut"
          >
            <i class="bi bi-box-arrow-right" aria-hidden="true" />
            {{ signingOut ? 'Cerrando sesión…' : 'Cerrar sesión' }}
          </button>
        </div>
      </div>
    </Transition>
  </div>
</template>
