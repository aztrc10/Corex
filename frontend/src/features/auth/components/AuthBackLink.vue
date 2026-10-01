<template>
  <RouterLink
    :to="{ name: 'login' }"
    class="focus-ring flex items-center gap-1.5 self-center rounded-md p-1.5 text-[13px] font-medium text-on-surface-variant transition-colors duration-150 hover:text-on-surface"
  >
    <i class="bi bi-arrow-left" aria-hidden="true" />
    Volver a iniciar sesión
  </RouterLink>
</template>
