import { useCallback, useState } from 'react'
import { lanesThatFit } from './time-grid'

/** A lane keeps this width, so that an exchange's hour and the start of its name can be read: « 13h58 Ada… ». */
const READABLE_LANE_IN_REM = 5.5
const DEFAULT_REM_IN_PIXELS = 16

/** How many readable lanes the column holds, measured again whenever its width changes. The ref goes on the column. */
export function useLanesThatFit() {
  const [width, setWidth] = useState(0)
  const measure = useCallback((column: HTMLElement | null) => {
    if (!column) return
    const observer = new ResizeObserver(() => setWidth(column.clientWidth))
    setWidth(column.clientWidth)
    observer.observe(column)
    return () => observer.disconnect()
  }, [])

  return { measure, lanes: lanesThatFit(width, READABLE_LANE_IN_REM * remInPixels()) }
}

function remInPixels(): number {
  return Number.parseFloat(getComputedStyle(document.documentElement).fontSize) || DEFAULT_REM_IN_PIXELS
}
