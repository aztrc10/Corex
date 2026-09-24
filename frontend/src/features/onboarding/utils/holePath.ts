/** A viewport-space rectangle, the unit every piece of tour geometry is measured in. */
export type Box = { x: number; y: number; width: number; height: number }

export type Hole = Box & { radius: number }

const round = (value: number) => Math.round(value * 100) / 100

/**
 * A hole collapsed to a point at the centre of `box`. Used to close the spotlight before a route
 * change and to open it again at the next target, so it never glides across two different pages.
 */
export function collapsed(box: Box): Hole {
  return { x: box.x + box.width / 2, y: box.y + box.height / 2, width: 0, height: 0, radius: 0 }
}

/**
 * The `clip-path: path(evenodd, …)` for an overlay that covers the viewport and leaves a rounded
 * hole over the spotlit element.
 *
 * Every hole produces the **same command list** — the viewport rectangle, then a rounded
 * rectangle drawn with four arcs — whatever its size, even collapsed to a point. That identical
 * structure is what lets the browser interpolate one path into the next, so a single
 * `transition: clip-path` glides the hole from target to target.
 */
export function holePath(viewportWidth: number, viewportHeight: number, hole: Hole): string {
  const x = round(hole.x)
  const y = round(hole.y)
  const w = round(Math.max(0, hole.width))
  const h = round(Math.max(0, hole.height))
  // A radius larger than half the shorter side would make the arcs overlap into a malformed shape.
  const r = round(Math.max(0, Math.min(hole.radius, w / 2, h / 2)))

  const outer = `M0 0H${round(viewportWidth)}V${round(viewportHeight)}H0Z`
  const inner = [
    `M${round(x + r)} ${y}`,
    `H${round(x + w - r)}`,
    `A${r} ${r} 0 0 1 ${round(x + w)} ${round(y + r)}`,
    `V${round(y + h - r)}`,
    `A${r} ${r} 0 0 1 ${round(x + w - r)} ${round(y + h)}`,
    `H${round(x + r)}`,
    `A${r} ${r} 0 0 1 ${x} ${round(y + h - r)}`,
    `V${round(y + r)}`,
    `A${r} ${r} 0 0 1 ${round(x + r)} ${y}`,
    'Z',
  ].join('')

  return `path(evenodd, "${outer}${inner}")`
}

/**
 * Whether this browser can cut the hole. When it cannot, the tour draws no overlay at all rather
 * than one without a hole: the worst case has to be a missing blur, never a covered target.
 */
export function canCutHole(): boolean {
  return typeof CSS !== 'undefined' && CSS.supports('clip-path', 'path(evenodd, "M0 0H1V1Z")')
}
