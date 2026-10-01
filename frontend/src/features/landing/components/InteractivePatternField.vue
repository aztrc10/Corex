<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { activeTheme } from '@/shared/services/theme';
import { gsap } from '@/features/landing/utils/motion';

// Drifting nodes linked to their neighbours, drawn on one canvas so the field costs no DOM.
// Desktop pointers pull a blue lens through it; phones get fewer nodes and no pointer.
const canvas = ref<HTMLCanvasElement | null>(null);

interface FieldNode {
  x: number;
  y: number;
  vx: number;
  vy: number;
  hot: boolean;
}

const LINK = 120;
const LENS = 170;

let context: CanvasRenderingContext2D | null = null;
let nodes: FieldNode[] = [];
let width = 0;
let height = 0;
let visible = true;
let animate = false;
let rect: DOMRect | null = null;
const pointer = { x: -1e4, y: -1e4 };
const colors = { ink: '', accent: '' };
const cleanups: (() => void)[] = [];

function readColors() {
  if (!canvas.value) return;
  const style = getComputedStyle(canvas.value);
  colors.ink = style.getPropertyValue('--landing-ink').trim();
  colors.accent = style.getPropertyValue('--landing-accent').trim();
}

function draw() {
  if (!context || !visible || document.hidden || !width) return;
  const box = rect ?? (rect = canvas.value!.getBoundingClientRect());
  const mx = pointer.x - box.left;
  const my = pointer.y - box.top;
  context.clearRect(0, 0, width, height);
  if (animate) {
    for (const node of nodes) {
      node.x = (node.x + node.vx + width) % width;
      node.y = (node.y + node.vy + height) % height;
      const dx = node.x - mx;
      const dy = node.y - my;
      const distance = Math.hypot(dx, dy);
      if (distance < LENS && distance > 0.1) {
        const push = (1 - distance / LENS) * 1.2;
        node.x += (dx / distance) * push;
        node.y += (dy / distance) * push;
      }
    }
  }
  context.lineWidth = 1;
  context.strokeStyle = colors.ink;
  for (let i = 0; i < nodes.length; i++) {
    const a = nodes[i]!;
    for (let j = i + 1; j < nodes.length; j++) {
      const b = nodes[j]!;
      const d2 = (a.x - b.x) ** 2 + (a.y - b.y) ** 2;
      if (d2 >= LINK * LINK) continue;
      context.globalAlpha = (1 - d2 / (LINK * LINK)) * 0.14;
      context.beginPath();
      context.moveTo(a.x, a.y);
      context.lineTo(b.x, b.y);
      context.stroke();
    }
  }
  for (const node of nodes) {
    const near = Math.hypot(node.x - mx, node.y - my) / (LENS * 1.3);
    if (near < 1) {
      context.strokeStyle = colors.accent;
      context.globalAlpha = (1 - near) * 0.5;
      context.beginPath();
      context.moveTo(node.x, node.y);
      context.lineTo(mx, my);
      context.stroke();
      context.strokeStyle = colors.ink;
      context.fillStyle = colors.accent;
      context.globalAlpha = 0.4 + (1 - near) * 0.6;
    } else {
      context.fillStyle = node.hot ? colors.accent : colors.ink;
      context.globalAlpha = node.hot ? 0.9 : 0.32;
    }
    context.fillRect(node.x - 1, node.y - 1, 2, 2);
  }
  context.globalAlpha = 1;
}

function resize(desktop: boolean) {
  const element = canvas.value;
  if (!element || !context) return;
  const ratio = Math.min(window.devicePixelRatio || 1, 1.5);
  width = element.clientWidth;
  height = element.clientHeight;
  element.width = width * ratio;
  element.height = height * ratio;
  context.setTransform(ratio, 0, 0, ratio, 0, 0);
  rect = null;
  const count = Math.min(desktop ? 140 : 60, Math.floor((width * height) / (desktop ? 12000 : 9000)));
  const speed = desktop ? 0.25 : 0.2;
  nodes = Array.from({ length: count }, (_, index) => ({
    x: Math.random() * width,
    y: Math.random() * height,
    vx: (Math.random() - 0.5) * speed,
    vy: (Math.random() - 0.5) * speed,
    hot: !desktop && index % 9 === 0,
  }));
  if (!animate) draw();
}

function listen(target: EventTarget, type: string, handler: EventListener) {
  target.addEventListener(type, handler, { passive: true });
  cleanups.push(() => target.removeEventListener(type, handler));
}

onMounted(() => {
  const element = canvas.value;
  context = element?.getContext('2d') ?? null;
  if (!element || !context) return;
  const desktop = window.matchMedia('(min-width: 900px)').matches;
  animate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  readColors();
  resize(desktop);

  if (typeof ResizeObserver !== 'undefined') {
    const observer = new ResizeObserver(() => resize(desktop));
    observer.observe(element);
    cleanups.push(() => observer.disconnect());
  }
  if (typeof IntersectionObserver !== 'undefined') {
    const observer = new IntersectionObserver(([entry]) => {
      visible = entry?.isIntersecting ?? true;
    });
    observer.observe(element);
    cleanups.push(() => observer.disconnect());
  }
  listen(window, 'scroll', () => {
    rect = null;
  });
  if (!animate) return;

  const hero = element.parentElement;
  if (hero && window.matchMedia('(min-width: 900px) and (hover: hover) and (pointer: fine)').matches) {
    listen(hero, 'pointermove', (event) => {
      pointer.x = (event as PointerEvent).clientX;
      pointer.y = (event as PointerEvent).clientY;
    });
    listen(hero, 'pointerleave', () => {
      pointer.x = pointer.y = -1e4;
    });
  }
  gsap.ticker.add(draw);
  cleanups.push(() => gsap.ticker.remove(draw));
});

// Colours come from the theme tokens; a canvas cannot follow them on its own.
watch(
  activeTheme,
  () => {
    readColors();
    if (!animate) draw();
  },
  { flush: 'post' },
);

onBeforeUnmount(() => {
  cleanups.splice(0).forEach((cleanup) => cleanup());
  context = null;
});
</script>

<template>
  <canvas ref="canvas" class="landing-field" aria-hidden="true" data-field />
</template>
