<script setup lang="ts">
import { computed } from 'vue'

import { activeTheme } from '@/shared/services/theme'

interface Media {
  video?: string
  poster?: string
}

// Video is active for dark theme; light theme uses clean studio ambient lighting.
const sources: Record<'light' | 'dark', Media> = {
  dark: { video: '/media/bg-dark.mp4', poster: '/media/bg-dark-poster.jpg' },
  light: { video: '/media/bg-light.mp4', poster: '/media/bg-light-poster.jpg' },
}

const media = computed<Media>(() => sources[activeTheme.value])
</script>

<template>
  <!-- Desktop: Video / poster background (hidden on mobile) -->
  <div
    v-if="media.poster || media.video"
    class="pointer-events-none fixed inset-0 z-0 hidden overflow-hidden lg:block"
    aria-hidden="true"
  >
    <img
      v-if="media.poster"
      :src="media.poster"
      alt=""
      class="auth-poster absolute inset-0 h-full w-full object-cover"
    />
    <video
      v-if="media.video"
      :key="media.video"
      class="auth-video absolute inset-0 h-full w-full object-cover"
      autoplay
      muted
      loop
      playsinline
      preload="metadata"
      :poster="media.poster"
    >
      <source :src="media.video" type="video/mp4" />
    </video>
    <div class="auth-scrim absolute inset-0"></div>
  </div>

  <!-- Mobile: Clean ambient glow without video -->
  <div
    class="pointer-events-none fixed inset-0 z-0 overflow-hidden lg:hidden"
    aria-hidden="true"
  >
    <div
      class="absolute -right-20 -top-20 h-[480px] w-[480px] rounded-full bg-primary/[0.06] blur-[100px]"
    />
    <div
      class="absolute -bottom-20 -left-20 h-[380px] w-[380px] rounded-full bg-primary/[0.04] blur-[90px]"
    />
  </div>
</template>
