<script setup lang="ts">
export interface BottomNavLink {
  name: string
  label: string
  icon: string
}

defineProps<{
  links: BottomNavLink[]
  /** Route name of the section currently on screen, nested views already resolved. */
  active: string
}>()
</script>

<template>
  <nav
    aria-label="Navegación principal"
    class="bottom-nav-safe fixed inset-x-0 bottom-0 z-40 border-t border-hairline bg-surface md:hidden"
  >
    <ul class="flex items-stretch">
      <li v-for="link in links" :key="link.name" class="min-w-0 flex-1">
        <RouterLink
          :to="{ name: link.name }"
          :aria-current="active === link.name ? 'page' : undefined"
          class="flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-2 transition active:bg-surface-2"
          :class="active === link.name ? 'text-primary' : 'text-on-surface-variant'"
        >
          <i :class="['bi', link.icon, 'text-base leading-none']" aria-hidden="true" />
          <span class="text-micro leading-none font-medium tracking-tight">
            {{ link.label }}
          </span>
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>
