import { type PointerEvent, useEffect, useEffectEvent, useRef, useState } from 'react'
import type { Slot } from '../planning'
import {
  DRAG_THRESHOLD_PX,
  landing,
  minutesAt,
  minutesOfTheDay,
  slotBetween,
  spotUnder,
  stretched,
  withTheGesture,
} from './gestures'
import type { CalendarMove } from './mutations'
import type { CalendarExchange } from './queries'

type Handling = 'move' | 'stretch'

type Dragging = {
  item: CalendarExchange
  handling: Handling
  /** Tells a drag apart from a click. */
  x: number
  y: number
  /** In minutes. */
  grabbedMinutes: number
  dragged: boolean
  occurredAt: Date
  durationInMinutes: number | null
}

type Choosing = { day: Date; from: number; to: number }

type Props = {
  items: CalendarExchange[]
  onMove: (move: CalendarMove) => void
  onChooseSlot?: (slot: Slot) => void
}

/**
 * Once an exchange is grabbed, the window follows the pointer. The exchange is drawn again in another column, and the
 * pointer may not be over that column.
 */
export function useGestures({ items, onMove, onChooseSlot }: Props) {
  const [dragging, setDragging] = useState<Dragging | null>(null)
  const [choosing, setChoosing] = useState<Choosing | null>(null)
  const draggedJustNow = useRef(false)

  const follow = useEffectEvent((event: globalThis.PointerEvent) => {
    if (!dragging) return
    const far = Math.hypot(event.clientX - dragging.x, event.clientY - dragging.y) >= DRAG_THRESHOLD_PX
    if (dragging.dragged || far) setDragging({ ...dragging, dragged: true, ...landed(dragging, event) })
  })

  const drop = useEffectEvent(() => {
    if (!dragging) return
    setDragging(null)
    if (!dragging.dragged) return
    draggedJustNow.current = true
    const { item, occurredAt, durationInMinutes } = dragging
    if (changed(dragging)) onMove({ item, occurredAt, durationInMinutes })
  })

  const grabbing = dragging !== null
  useEffect(() => {
    if (!grabbing) return
    const moved = (event: globalThis.PointerEvent) => follow(event)
    const released = () => drop()
    const leave = () => setDragging(null)
    window.addEventListener('pointermove', moved)
    window.addEventListener('pointerup', released)
    window.addEventListener('pointercancel', leave)
    return () => {
      window.removeEventListener('pointermove', moved)
      window.removeEventListener('pointerup', released)
      window.removeEventListener('pointercancel', leave)
    }
  }, [grabbing])

  const grab = (item: CalendarExchange, handling: Handling) => (event: PointerEvent<HTMLElement>) => {
    draggedJustNow.current = false
    if (!item.exchange._links.move || event.button !== 0) return
    event.stopPropagation()
    const occurredAt = new Date(item.exchange.occurredAt)
    const spot = spotUnder(event.clientX, event.clientY)
    setDragging({
      item,
      handling,
      x: event.clientX,
      y: event.clientY,
      grabbedMinutes: spot?.minutes == null ? 0 : spot.minutes - minutesOfTheDay(occurredAt),
      dragged: false,
      occurredAt,
      durationInMinutes: item.exchange.durationInMinutes ?? null,
    })
  }

  /** A drag may end with a click on what was dragged, and that click must not open it. */
  const unlessDraggedJustNow = (click: () => void) => {
    if (!draggedJustNow.current) click()
    draggedJustNow.current = false
  }

  const startChoosing = (day: Date) => (event: PointerEvent<HTMLElement>) => {
    if (!onChooseSlot || event.button !== 0 || event.target !== event.currentTarget) return
    event.currentTarget.setPointerCapture?.(event.pointerId)
    const minutes = minutesAt(event.currentTarget, event.clientY)
    setChoosing({ day, from: minutes, to: minutes })
  }

  const choose = (event: PointerEvent<HTMLElement>) => {
    if (choosing) setChoosing({ ...choosing, to: minutesAt(event.currentTarget, event.clientY) })
  }

  const chosen = () => {
    if (!choosing) return
    setChoosing(null)
    onChooseSlot?.(slotBetween(choosing.day, choosing.from, choosing.to))
  }

  const shownMoved = dragging?.dragged ? { id: dragging.item.exchange.id, ...dragging } : null

  return {
    shown: withTheGesture(items, shownMoved),
    draggedId: shownMoved?.id ?? null,
    choosing: choosing && slotBetween(choosing.day, choosing.from, choosing.to),
    choosingDay: choosing?.day ?? null,
    unlessDraggedJustNow,
    grab,
    slotHandlers: (day: Date) => ({
      onPointerDown: startChoosing(day),
      onPointerMove: choose,
      onPointerUp: chosen,
      onPointerCancel: () => setChoosing(null),
    }),
  }
}

function landed(dragging: Dragging, event: globalThis.PointerEvent) {
  const spot = spotUnder(event.clientX, event.clientY)
  if (!spot) return {}
  const original = new Date(dragging.item.exchange.occurredAt)
  if (dragging.handling === 'stretch')
    return spot.minutes === null ? {} : { durationInMinutes: stretched(original, spot.minutes) }
  return { occurredAt: landing(original, spot, dragging.grabbedMinutes) }
}

function changed({ item, occurredAt, durationInMinutes }: Dragging): boolean {
  return (
    occurredAt.getTime() !== new Date(item.exchange.occurredAt).getTime() ||
    durationInMinutes !== (item.exchange.durationInMinutes ?? null)
  )
}
