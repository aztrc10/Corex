<script setup lang="ts">
import { computed } from 'vue'

import BaseBadge from '@/shared/components/ui/BaseBadge.vue'
import BaseCard from '@/shared/components/ui/BaseCard.vue'
import { formatDayMonthYear, formatTimeAgo, parseApiDate } from '@/shared/utils/date'
import type { User, UserRole } from '@/features/auth/services/authService'

const props = defineProps<{ user: User }>()

const ROLE_LABEL = { user: 'Usuario', admin: 'Administrador' } satisfies Record<UserRole, string>

const initials = computed(() =>
  props.user.name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((word) => word.charAt(0).toUpperCase())
    .join(''),
)

const memberSince = computed(() => {
  const date = parseApiDate(props.user.created_at)

  return date ? formatDayMonthYear(date) : '—'
})

const lastLogin = computed(() => {
  const date = parseApiDate(props.user.last_login_at)

  return date ? formatTimeAgo(date, new Date()) : '—'
})
</script>

<template>
  <BaseCard>
    <h2 class="mb-4 text-base font-semibold text-on-surface">Perfil</h2>

    <div class="mb-4 flex items-center gap-3">
      <span
        class="flex size-11 shrink-0 items-center justify-center rounded-lg border border-primary/30 bg-primary/10 text-[15px] font-semibold tracking-wide text-primary-accent"
        aria-hidden="true"
      >
        {{ initials }}
      </span>
      <div class="flex min-w-0 flex-col">
        <span class="truncate text-sm font-semibold text-on-surface">{{ user.name }}</span>
        <span v-if="user.username" class="truncate font-mono text-xs text-on-surface-variant">
          @{{ user.username }}
        </span>
      </div>
    </div>

    <dl class="flex flex-col border-t border-hairline text-ui">
      <div
        class="flex flex-col gap-1 border-b border-hairline py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4"
      >
        <dt class="text-xs text-on-surface-variant">Correo</dt>
        <dd class="flex min-w-0 flex-wrap items-center gap-2 text-on-surface">
          <span class="truncate">{{ user.email }}</span>
          <BaseBadge variant="success" size="xs" icon="bi-patch-check">Verificado</BaseBadge>
        </dd>
      </div>
      <div class="flex items-center justify-between gap-4 border-b border-hairline py-3">
        <dt class="text-xs text-on-surface-variant">Rol</dt>
        <dd class="text-on-surface">{{ ROLE_LABEL[user.role] }}</dd>
      </div>
      <div class="flex items-center justify-between gap-4 border-b border-hairline py-3">
        <dt class="text-xs text-on-surface-variant">Miembro desde</dt>
        <dd class="tabular font-mono text-on-surface">{{ memberSince }}</dd>
      </div>
      <div class="flex items-center justify-between gap-4 pt-3">
        <dt class="text-xs text-on-surface-variant">Último acceso</dt>
        <dd class="text-on-surface">{{ lastLogin }}</dd>
      </div>
    </dl>
  </BaseCard>
</template>
