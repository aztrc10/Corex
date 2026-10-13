/** Viewports that get the pinned, scroll-driven landing; every other one keeps the static layout. */
export const CINEMATIC_QUERY =
  '(min-width: 900px) and (min-height: 700px) and (hover: hover) and (pointer: fine)';

const REDUCED_MOTION_QUERY = '(prefers-reduced-motion: reduce)';

export function prefersCinematic(): boolean {
  return matchMedia(CINEMATIC_QUERY).matches && !matchMedia(REDUCED_MOTION_QUERY).matches;
}

/**
 * Inline script for the prerendered landing, placed right after `#app`. It switches the landing to
 * the cinematic layout before the first paint, as useLandingMotion does once it runs, so the hero
 * never jumps from the static layout to the pinned one.
 */
export const cinematicFirstFrameScript = `<script>(function () {
  var landing = document.querySelector('#app .landing');
  if (landing && matchMedia(${JSON.stringify(CINEMATIC_QUERY)}).matches && !matchMedia(${JSON.stringify(REDUCED_MOTION_QUERY)}).matches) landing.dataset.motion = 'cinematic';
})();</script>`;
